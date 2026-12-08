<?php

declare(strict_types=1);

namespace App\Modules\Payment\Services;

use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Services\CouponService;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderStatusHistory;
use App\Modules\Order\Notifications\OrderPlacedNotification;
use App\Modules\Order\Services\OrderHistory;
use App\Modules\Payment\Exceptions\GatewayException;
use App\Modules\Payment\Exceptions\PaymentRuleViolation;
use App\Modules\Payment\Jobs\ProcessPaymentWebhook;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\Refund;
use App\Modules\Payment\Support\GatewayPayment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Online payments for orders (decisions A6, A7, D3):
 * - intent: a gateway order for the exact amount, created on the server;
 * - verify: the checkout signature is checked on the server and the payment status is
 *   read from the gateway, never from the client;
 * - webhooks are the source of truth: verified, written to a ledger with a unique event
 *   id (duplicates are ignored) and processed by a queued job;
 * - capture confirms the order once: the reservation becomes a sale;
 * - a payment captured for an order that was cancelled, expired or already paid is
 *   refunded automatically;
 * - reservations not paid in time are released and the order marked payment_failed.
 */
class PaymentService
{
    public function __construct(
        protected PaymentGatewayManager $gateways,
        protected StockService $stock,
        protected OrderHistory $history,
        protected RefundService $refunds,
        protected CouponService $coupons,
    ) {
    }

    /**
     * What the checkout widget needs to collect payment for $order.
     *
     * @return array<string, mixed>
     */
    public function createIntent(Order $order): array
    {
        $this->ensurePayable($order);

        $gateway = $this->gateways->for($order->payment_method);
        $amount = $order->grandTotalPaise();

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', $gateway->name())
            ->whereIn('status', [Payment::CREATED, Payment::FAILED])
            ->where('amount', $order->grand_total)
            ->latest('id')
            ->first();

        if ($payment === null) {
            try {
                $gatewayOrder = $gateway->createOrder($amount, $order->currency, $order->number, ['order_id' => $order->uuid]);
            } catch (GatewayException $e) {
                Log::error('Payment gateway order could not be created.', ['order' => $order->number, 'error' => $e->getMessage()]);

                throw new PaymentRuleViolation('Payment could not be started. Try again in a moment.');
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'gateway' => $gateway->name(),
                'gateway_order_id' => $gatewayOrder->id,
                'amount' => $order->grand_total,
                'currency' => $order->currency,
                'status' => Payment::CREATED,
                'raw' => $gatewayOrder->raw,
            ]);
        }

        $shopper = $order->shopper;

        return [
            'payment_id' => $payment->uuid,
            'gateway' => $gateway->name(),
            'key_id' => $gateway->publicKey(),
            'gateway_order_id' => $payment->gateway_order_id,
            'amount' => $amount,
            'currency' => $order->currency,
            'order_id' => $order->uuid,
            'order_number' => $order->number,
            'pay_by' => $order->reservation_expires_at?->toIso8601String(),
            'prefill' => ['name' => $shopper?->name, 'email' => $shopper?->email, 'contact' => $shopper?->phone],
        ];
    }

    /**
     * The shopper's app reports a finished checkout. The signature proves the ids came
     * from the gateway; the status and amount are then read from the gateway itself.
     */
    public function verify(Order $order, string $gatewayOrderId, string $gatewayPaymentId, string $signature): Order
    {
        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway_order_id', $gatewayOrderId)
            ->first() ?? throw new PaymentRuleViolation('Payment verification failed.');

        $gateway = $this->gateways->for($payment->gateway);

        if (! $gateway->verifyCheckoutSignature($gatewayOrderId, $gatewayPaymentId, $signature)) {
            Log::warning('Payment signature mismatch.', ['order' => $order->number, 'payment' => $gatewayPaymentId]);

            throw new PaymentRuleViolation('Payment verification failed.');
        }

        try {
            $gatewayPayment = $gateway->fetchPayment($gatewayPaymentId);
        } catch (GatewayException $e) {
            Log::error('Payment could not be fetched for verification.', ['order' => $order->number, 'error' => $e->getMessage()]);

            throw new PaymentRuleViolation('We could not confirm the payment yet. It will be confirmed automatically once we hear from the payment gateway.');
        }

        $this->apply($payment, $gatewayPayment);

        return $order->fresh();
    }

    /**
     * What to tell the shopper after verify(): paid, paid too late (refunded automatically)
     * or not completed. Shared by the customer API and the storefront website.
     */
    public function outcomeMessage(Order $order, string $gatewayPaymentId): string
    {
        $payment = Payment::query()->where('order_id', $order->id)->where('gateway_payment_id', $gatewayPaymentId)->first();

        return match (true) {
            $payment !== null && $this->isOrphan($payment, $order) => 'We received this payment after the order was closed or already paid. It is being refunded automatically.',
            $order->payment_status->value === 'paid' => 'Payment received. Your order is confirmed.',
            default => 'Payment not completed.',
        };
    }

    /**
     * Records a verified webhook in the ledger and queues it. Returns false for a
     * delivery already recorded. The caller has verified nothing: this method checks the
     * signature first and throws PaymentRuleViolation when it is wrong.
     */
    public function receiveWebhook(string $gatewayName, string $rawBody, string $signature, ?string $eventId): bool
    {
        $gateway = $this->gateways->for($gatewayName);

        if (! $gateway->verifyWebhookSignature($rawBody, $signature)) {
            throw new PaymentRuleViolation('Invalid webhook signature.');
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            throw new PaymentRuleViolation('Invalid webhook body.');
        }

        $event = $gateway->parseWebhook($payload, $eventId);

        try {
            $ledger = PaymentWebhookEvent::query()->create([
                'gateway' => $gateway->name(),
                'event_id' => $event->id,
                'type' => substr($event->type, 0, 60),
                'payload' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        ProcessPaymentWebhook::dispatch($ledger->id);

        return true;
    }

    /**
     * Acts on a ledger entry once. Called by the queued job.
     */
    public function processWebhook(PaymentWebhookEvent $ledger): void
    {
        if ($ledger->processed_at !== null) {
            return;
        }

        $event = $this->gateways->for($ledger->gateway)->parseWebhook($ledger->payload, $ledger->event_id);

        $isPaymentEvent = str_starts_with($event->type, 'payment.') || $event->type === 'order.paid';

        if ($isPaymentEvent && $event->payment?->orderId !== null) {
            $payment = Payment::query()
                ->where('gateway', $ledger->gateway)
                ->where('gateway_order_id', $event->payment->orderId)
                ->first();

            // A payment for a gateway order we did not create is not ours: ignore it.
            if ($payment !== null) {
                $this->apply($payment, $event->payment);
            }
        }

        if ($event->refund !== null && str_starts_with($event->type, 'refund.')) {
            $this->refunds->sync($event->refund);
        }

        $ledger->update(['processed_at' => now()]);
    }

    /**
     * Applies the gateway's view of a payment to our records. Safe to call any number of
     * times and in any order: a failure never undoes a capture, and a capture confirms an
     * order only once.
     */
    public function apply(Payment $payment, GatewayPayment $remote): void
    {
        if ($remote->orderId !== null && $remote->orderId !== $payment->gateway_order_id) {
            Log::warning('Gateway payment belongs to another gateway order.', ['payment' => $payment->uuid, 'remote' => $remote->id]);

            return;
        }

        $captured = null;
        $notifyOrder = null;

        DB::transaction(function () use ($payment, $remote, &$captured, &$notifyOrder) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $row = $this->rowFor(Payment::query()->lockForUpdate()->findOrFail($payment->id), $remote);

            if ($row->isCaptured()) {
                $captured = $row;

                return;
            }

            if (! $remote->wasCaptured()) {
                $row->update([
                    'gateway_payment_id' => $row->gateway_payment_id ?? $remote->id,
                    'status' => $remote->status === GatewayPayment::FAILED ? Payment::FAILED : $row->status,
                    'method' => $remote->method,
                    'error_code' => $remote->errorCode,
                    'error_description' => $remote->errorDescription,
                    'raw' => $remote->raw,
                ]);

                return;
            }

            if ($remote->amount !== $row->amountPaise() || strtoupper($remote->currency) !== strtoupper($row->currency)) {
                Log::critical('Captured amount does not match the order.', ['order' => $order->number, 'remote' => $remote->id, 'amount' => $remote->amount]);
                $row->update(['error_code' => 'AMOUNT_MISMATCH', 'raw' => $remote->raw]);

                return;
            }

            $row->update([
                'gateway_payment_id' => $remote->id,
                'status' => Payment::CAPTURED,
                'method' => $remote->method,
                'error_code' => null,
                'error_description' => null,
                'raw' => $remote->raw,
                'captured_at' => now(),
            ]);

            $captured = $row;

            if ($this->isOrphan($row, $order)) {
                // Paid after the order was cancelled or expired, or paid twice.
                $this->history->record($order, $order->status, $order->status, OrderStatusHistory::ACTOR_GATEWAY, note: 'Payment received after the order closed; it is refunded automatically.');

                return;
            }

            $quantities = $order->load('items')->stockQuantities();
            $this->stock->release($quantities, $order);
            $this->stock->sell($quantities, $order);

            $order->update([
                'status' => OrderStatus::Confirmed,
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'reservation_expires_at' => null,
            ]);
            $this->history->record($order, OrderStatus::PendingPayment, OrderStatus::Confirmed, OrderStatusHistory::ACTOR_GATEWAY, note: 'Payment received.');
            $notifyOrder = $order;
        }, 3);

        if ($notifyOrder !== null) {
            $notifyOrder->shopper->notify(new OrderPlacedNotification($notifyOrder->id));
        }

        // Outside the transaction: the refund calls the gateway. When it fails, the next
        // delivery of the webhook (or the expiry check) reaches this point again and retries
        // with the same idempotency key.
        if ($captured !== null && $this->isOrphan($captured->fresh(), $captured->order()->first())) {
            $this->refundOrphan($captured->fresh());
        }
    }

    private function refundOrphan(Payment $payment): void
    {
        $key = 'auto-'.$payment->uuid;
        $previous = Refund::query()->where('idempotency_key', $key)->first();
        $left = $payment->amountPaise() - $payment->refundedPaise();

        // Started before but not confirmed by the gateway: retry with the same key.
        // Not started: refund what is left (staff may have refunded part already).
        if ($previous !== null ? $previous->gateway_refund_id === null : $left > 0) {
            $this->refunds->refund(
                $payment,
                $previous !== null ? (int) round((float) $previous->amount * 100) : $left,
                'Automatic refund: payment received after the order closed.',
                idempotencyKey: $key,
            );
        }
    }

    /**
     * A captured payment that did not pay for the order: the order closed unpaid
     * (cancelled or expired) before it arrived, or an earlier payment already paid it.
     */
    public function isOrphan(Payment $payment, Order $order): bool
    {
        if (! $payment->isCaptured()) {
            return false;
        }

        if ($order->paid_at === null) {
            return $order->status !== OrderStatus::PendingPayment;
        }

        return Payment::query()
            ->where('order_id', $order->id)
            ->whereKeyNot($payment->id)
            ->whereIn('status', [Payment::CAPTURED, Payment::PARTIALLY_REFUNDED, Payment::REFUNDED])
            ->where(fn ($query) => $query->where('captured_at', '<', $payment->captured_at)
                ->orWhere(fn ($query) => $query->where('captured_at', $payment->captured_at)->where('id', '<', $payment->id)))
            ->exists();
    }

    /**
     * Releases stock held by orders whose payment window has passed. Each order is first
     * checked with the gateway, so a payment whose webhook is late still confirms it.
     */
    public function expireOverdue(): int
    {
        $expired = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('reservation_expires_at', '<', now())
            ->orderBy('id')
            ->each(function (Order $order) use (&$expired) {
                $expired += $this->expire($order) ? 1 : 0;
            });

        return $expired;
    }

    /**
     * Returns true when the order was expired; false when it turned out to be paid, is no
     * longer pending, or the gateway could not be asked (it is tried again next run).
     */
    public function expire(Order $order): bool
    {
        foreach (Payment::query()->where('order_id', $order->id)->whereNotNull('gateway_order_id')->get() as $payment) {
            try {
                foreach ($this->gateways->for($payment->gateway)->paymentsForOrder($payment->gateway_order_id) as $remote) {
                    $this->apply($payment, $remote);
                }
            } catch (GatewayException $e) {
                Log::warning('Could not check payments before expiring an order.', ['order' => $order->number, 'error' => $e->getMessage()]);

                return false;
            }
        }

        return DB::transaction(function () use ($order) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::PendingPayment) {
                return false;
            }

            $this->stock->release($order->load('items')->stockQuantities(), $order);
            $this->coupons->release($order->id);

            $order->update([
                'status' => OrderStatus::PaymentFailed,
                'payment_status' => PaymentStatus::Failed,
                'reservation_expires_at' => null,
            ]);
            $this->history->record($order, OrderStatus::PendingPayment, OrderStatus::PaymentFailed, OrderStatusHistory::ACTOR_SYSTEM, note: 'Payment not received in time; stock released.');

            return true;
        }, 3);
    }

    private function ensurePayable(Order $order): void
    {
        if ($order->isCashOnDelivery()) {
            throw new PaymentRuleViolation('This order is paid on delivery.');
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            throw new PaymentRuleViolation('This order is already paid.');
        }

        if ($order->status !== OrderStatus::PendingPayment) {
            throw new PaymentRuleViolation('This order can no longer be paid.');
        }

        if ($order->reservation_expires_at !== null && $order->reservation_expires_at->isPast()) {
            $this->expire($order);

            if ($order->fresh()->status !== OrderStatus::Confirmed) {
                throw new PaymentRuleViolation('The time to pay for this order has run out. Place the order again.');
            }

            throw new PaymentRuleViolation('This order is already paid.');
        }
    }

    /**
     * The row for this gateway payment: the attempt row itself, or a new row when the same
     * gateway order was paid a second time.
     */
    private function rowFor(Payment $row, GatewayPayment $remote): Payment
    {
        if ($row->gateway_payment_id === null || $row->gateway_payment_id === $remote->id || ! $row->isCaptured()) {
            return $row;
        }

        return Payment::query()->firstOrCreate(
            ['gateway' => $row->gateway, 'gateway_payment_id' => $remote->id],
            ['order_id' => $row->order_id, 'amount' => $row->amount, 'currency' => $row->currency, 'status' => Payment::CREATED],
        );
    }
}
