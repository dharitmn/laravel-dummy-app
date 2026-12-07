<?php

declare(strict_types=1);

namespace App\Modules\Payment\Services;

use App\Models\User;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Exceptions\GatewayException;
use App\Modules\Payment\Exceptions\PaymentRuleViolation;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Refund;
use App\Modules\Payment\Support\GatewayRefund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Refunds through the payment's own gateway (decision D3). Each refund has an idempotency
 * key sent to the gateway, so retrying a refund whose answer was lost does not pay twice.
 * Money in paise.
 */
class RefundService
{
    public function __construct(protected PaymentGatewayManager $gateways)
    {
    }

    public function refund(Payment $payment, int $amount, string $reason, ?User $requestedBy = null, ?string $idempotencyKey = null): Refund
    {
        $key = $idempotencyKey ?? (string) Str::uuid();

        $refund = DB::transaction(function () use ($payment, $amount, $reason, $requestedBy, $key) {
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($existing = Refund::query()->where('idempotency_key', $key)->first()) {
                return $existing;
            }

            if (! $payment->isCaptured() || $payment->gateway_payment_id === null || $payment->gateway === 'cod') {
                throw new PaymentRuleViolation('Only online payments that were received can be refunded here.');
            }

            $left = $payment->amountPaise() - $payment->refundedPaise();

            if ($amount <= 0 || $amount > $left) {
                throw new PaymentRuleViolation('The refund must be more than ₹0.00 and at most ₹'.number_format($left / 100, 2).'.');
            }

            return Refund::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'amount' => number_format($amount / 100, 2, '.', ''),
                'reason' => $reason,
                'status' => Refund::PENDING,
                'idempotency_key' => $key,
                'requested_by' => $requestedBy?->id,
            ]);
        });

        if ($refund->gateway_refund_id !== null) {
            return $refund;
        }

        try {
            $result = $this->gateways->for($payment->gateway)->refund(
                $payment->gateway_payment_id,
                (int) round((float) $refund->amount * 100),
                $key,
                ['order' => (string) $payment->order?->number, 'refund' => $refund->uuid],
            );
        } catch (GatewayException $e) {
            Log::error('Refund failed at the payment gateway.', ['refund' => $refund->uuid, 'error' => $e->getMessage()]);
            $refund->update(['status' => Refund::FAILED, 'error' => Str::limit($e->getMessage(), 250)]);
            $this->syncOrder($refund->order);

            throw new PaymentRuleViolation('The refund could not be started at the payment gateway. Try again.');
        }

        $this->applyGatewayRefund($refund, $result);

        return $refund->fresh();
    }

    /**
     * Staff refund against an order (admin screen and staff API). Refunds the given online
     * payment, or the oldest one that still has money left. $clientKey is the key the
     * client sent; it is scoped to the order and hashed to fit refunds.idempotency_key.
     */
    public function refundOrder(Order $order, int $amount, string $reason, User $staff, string $clientKey, ?string $paymentUuid = null): Refund
    {
        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', '!=', 'cod')
            ->whereIn('status', [Payment::CAPTURED, Payment::PARTIALLY_REFUNDED])
            ->when($paymentUuid, fn ($query, string $uuid) => $query->where('uuid', $uuid))
            ->oldest('captured_at')
            ->first() ?? throw new PaymentRuleViolation('This order has no online payment that can be refunded.');

        return $this->refund($payment, $amount, $reason, $staff, 'staff-'.substr(hash('sha256', $order->uuid.'|'.$clientKey), 0, 58));
    }

    /**
     * Status update from a refund webhook. Unknown refunds are ignored.
     */
    public function sync(GatewayRefund $result): void
    {
        $refund = Refund::query()->where('gateway_refund_id', $result->id)->first();

        if ($refund !== null) {
            $this->applyGatewayRefund($refund, $result);
        }
    }

    /**
     * Recomputes refunded totals and refund statuses on the order and its payments.
     */
    public function syncOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payments = Payment::query()->where('order_id', $order->id)->get();

            $refunded = 0;
            $captured = 0;
            foreach ($payments as $payment) {
                if (! $payment->isCaptured()) {
                    continue;
                }

                $paymentRefunded = $payment->refundedPaise();
                $refunded += $paymentRefunded;
                $captured += $payment->amountPaise();
                $payment->update(['status' => match (true) {
                    $paymentRefunded >= $payment->amountPaise() => Payment::REFUNDED,
                    $paymentRefunded > 0 => Payment::PARTIALLY_REFUNDED,
                    default => Payment::CAPTURED,
                }]);
            }

            $order->refunded_total = number_format($refunded / 100, 2, '.', '');

            if ($refunded > 0) {
                $order->payment_status = $refunded >= $captured ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;
            }

            $order->save();
        });
    }

    private function applyGatewayRefund(Refund $refund, GatewayRefund $result): void
    {
        $status = match ($result->status) {
            'processed' => Refund::PROCESSED,
            'failed' => Refund::FAILED,
            default => Refund::PENDING,
        };

        $refund->update([
            'gateway_refund_id' => $result->id,
            'status' => $status,
            'raw' => $result->raw,
            'processed_at' => $status === Refund::PROCESSED ? ($refund->processed_at ?? now()) : $refund->processed_at,
        ]);

        $this->syncOrder($refund->order);
    }
}
