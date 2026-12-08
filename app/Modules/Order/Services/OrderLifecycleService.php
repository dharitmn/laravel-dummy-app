<?php

declare(strict_types=1);

namespace App\Modules\Order\Services;

use App\Models\User;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Services\CouponService;
use App\Modules\Order\Enums\FulfilmentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Exceptions\OrderRuleViolation;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderStatusHistory;
use App\Modules\Order\Models\Shipment;
use App\Modules\Order\Notifications\OrderStatusNotification;
use App\Modules\Payment\Exceptions\PaymentRuleViolation;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\RefundService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Moves orders through their lifecycle after placement (decision A16). Used by the staff
 * API, the shopper API and later the admin screens. Every change locks the order row, so
 * a payment webhook and a cancellation cannot both win.
 *
 * Stock (A7, through StockService only):
 * - cancelling an order awaiting payment releases its reservation;
 * - cancelling a confirmed, processing or packed order puts the sold stock back
 *   (Cancellation movement);
 * - a return puts the goods back (Return movement) unless staff say they are not
 *   resellable.
 * Money: captured online payments are refunded in full on cancellation and, unless staff
 * say otherwise, on return. Cash on delivery is recorded as paid when the order is
 * delivered; cash refunds happen outside the system.
 */
class OrderLifecycleService
{
    public function __construct(
        protected StockService $stock,
        protected CouponService $coupons,
        protected OrderHistory $history,
        protected RefundService $refunds,
        protected InvoiceService $invoices,
    ) {
    }

    /**
     * Staff move an order to the next status. Cancelled and Returned have their own
     * methods because they move stock and money.
     *
     * @param  array{carrier?: ?string, tracking_number?: ?string, tracking_url?: ?string}  $shipment
     */
    public function advance(Order $order, OrderStatus $to, User $staff, ?string $note = null, array $shipment = []): Order
    {
        if ($to === OrderStatus::Cancelled) {
            return $this->cancel($order, $note ?: 'Cancelled by the store.', $staff);
        }

        if ($to === OrderStatus::Returned) {
            return $this->markReturned($order, $staff, $note);
        }

        $order = DB::transaction(function () use ($order, $to, $staff, $note, $shipment) {
            $order = $this->lock($order);
            $from = $order->status;

            if (! in_array($to, $from->staffTransitions(), true)) {
                throw new OrderRuleViolation("An order that is {$this->label($from)} cannot be moved to {$this->label($to)}.");
            }

            $changes = ['status' => $to];

            if ($to === OrderStatus::Packed) {
                $changes['fulfilment_status'] = FulfilmentStatus::Packed;
            }

            if ($to === OrderStatus::Shipped) {
                $changes['fulfilment_status'] = FulfilmentStatus::Shipped;
                Shipment::query()->updateOrCreate(['order_id' => $order->id], array_filter([
                    'carrier' => $shipment['carrier'] ?? null,
                    'tracking_number' => $shipment['tracking_number'] ?? null,
                    'tracking_url' => $shipment['tracking_url'] ?? null,
                ], fn ($value) => filled($value)) + ['shipped_at' => now(), 'created_by' => $staff->id]);
            }

            if ($to === OrderStatus::Delivered) {
                $changes['fulfilment_status'] = FulfilmentStatus::Delivered;
                Shipment::query()->firstOrCreate(['order_id' => $order->id], ['shipped_at' => now(), 'created_by' => $staff->id])
                    ->update(['delivered_at' => now()]);

                if ($order->isCashOnDelivery() && $order->payment_status === PaymentStatus::Pending) {
                    $this->settleCashOnDelivery($order);
                    $changes += ['payment_status' => PaymentStatus::Paid, 'paid_at' => now()];
                }
            }

            $order->update($changes);
            $this->history->record($order, $from, $to, OrderStatusHistory::ACTOR_STAFF, $staff, $note);

            // The GST invoice is issued when the goods leave (D8). Same transaction as the
            // status change, so a failure leaves neither and no invoice number is lost.
            if ($to === OrderStatus::Shipped) {
                $this->invoices->issue($order);
            }

            return $order;
        }, 3);

        $this->notify($order);

        return $order->fresh();
    }

    /**
     * What to tell the shopper after cancel(): whether a refund was started.
     */
    public static function cancelledMessage(Order $order): string
    {
        return (float) $order->refunded_total > 0 ? 'Order cancelled. Your refund has been started.' : 'Order cancelled.';
    }

    /**
     * Cancels an order for the shopper ($staff null) or for staff. The shopper may cancel
     * until the order is packed; staff until it ships.
     */
    public function cancel(Order $order, string $reason, ?User $staff = null): Order
    {
        $order = DB::transaction(function () use ($order, $reason, $staff) {
            $order = $this->lock($order);
            $from = $order->status;

            if ($from === OrderStatus::Cancelled) {
                throw new OrderRuleViolation('This order is already cancelled.');
            }

            $allowed = $staff === null
                ? $from->shopperCanCancel()
                : in_array(OrderStatus::Cancelled, $from->staffTransitions(), true);

            if (! $allowed) {
                throw new OrderRuleViolation($staff === null
                    ? 'This order can no longer be cancelled. Contact us if you need help.'
                    : "An order that is {$this->label($from)} cannot be cancelled.");
            }

            $quantities = $order->load('items')->stockQuantities();

            if ($from === OrderStatus::PendingPayment) {
                $this->stock->release($quantities, $order);
            } else {
                $this->stock->restock($quantities, $order, StockMovementType::Cancellation, $staff);
            }

            $this->coupons->release($order->id);

            $order->update([
                'status' => OrderStatus::Cancelled,
                'fulfilment_status' => FulfilmentStatus::Cancelled,
                'payment_status' => $order->payment_status === PaymentStatus::Pending ? PaymentStatus::Voided : $order->payment_status,
                'reservation_expires_at' => null,
                'cancelled_at' => now(),
                'cancellation_reason' => mb_substr($reason, 0, 255),
            ]);
            $this->history->record(
                $order, $from, OrderStatus::Cancelled,
                $staff ? OrderStatusHistory::ACTOR_STAFF : OrderStatusHistory::ACTOR_SHOPPER, $staff, $reason,
            );

            return $order;
        }, 3);

        $this->refundAll($order, 'cancel', 'Order cancelled: '.$reason, $staff);
        $this->notify($order);

        return $order->fresh();
    }

    /**
     * Records goods coming back after shipping. $restock false when they cannot be sold
     * again; $refund false when staff settle the money another way.
     */
    public function markReturned(Order $order, User $staff, ?string $note = null, bool $restock = true, bool $refund = true): Order
    {
        $order = DB::transaction(function () use ($order, $staff, $note, $restock) {
            $order = $this->lock($order);
            $from = $order->status;

            if (! in_array(OrderStatus::Returned, $from->staffTransitions(), true)) {
                throw new OrderRuleViolation("An order that is {$this->label($from)} cannot be marked returned.");
            }

            if ($restock) {
                $this->stock->restock($order->load('items')->stockQuantities(), $order, StockMovementType::Return, $staff);
            }

            $order->update([
                'status' => OrderStatus::Returned,
                'fulfilment_status' => FulfilmentStatus::Returned,
                // Cash never collected (returned before delivery) is no longer due.
                'payment_status' => $order->payment_status === PaymentStatus::Pending ? PaymentStatus::Voided : $order->payment_status,
            ]);
            $this->history->record($order, $from, OrderStatus::Returned, OrderStatusHistory::ACTOR_STAFF, $staff, trim(($note ?? '').($restock ? '' : ' (not restocked)')) ?: null);

            return $order;
        }, 3);

        if ($refund) {
            $this->refundAll($order, 'return', 'Order returned.', $staff);
        }

        $this->notify($order);

        return $order->fresh();
    }

    /**
     * Refunds what is left of every captured online payment. A gateway failure leaves a
     * failed refund on record and a note on the order; staff retry from the refunds
     * endpoint. Keys are stable, so calling this twice never refunds twice.
     */
    private function refundAll(Order $order, string $purpose, string $reason, ?User $staff): void
    {
        $payments = Payment::query()->where('order_id', $order->id)->where('gateway', '!=', 'cod')->get();

        foreach ($payments as $payment) {
            $left = $payment->amountPaise() - $payment->refundedPaise();

            if (! $payment->isCaptured() || $left <= 0) {
                continue;
            }

            try {
                $this->refunds->refund($payment, $left, $reason, $staff, "{$purpose}-{$payment->uuid}");
            } catch (PaymentRuleViolation $e) {
                Log::error('Automatic refund failed.', ['order' => $order->number, 'payment' => $payment->uuid, 'error' => $e->getMessage()]);
                $this->history->record($order, $order->status, $order->status, OrderStatusHistory::ACTOR_SYSTEM, note: 'Refund could not be started at the payment gateway; retry it from the refunds screen.');
            }
        }
    }

    private function settleCashOnDelivery(Order $order): void
    {
        Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => 'cod',
            'amount' => $order->grand_total,
            'currency' => $order->currency,
            'status' => Payment::CAPTURED,
            'method' => 'cash',
            'captured_at' => now(),
        ]);
    }

    private function notify(Order $order): void
    {
        if (in_array($order->status, OrderStatusNotification::STATUSES, true)) {
            $order->shopper?->notify(new OrderStatusNotification($order->id, $order->status->value));
        }
    }

    private function lock(Order $order): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($order->id);
    }

    private function label(OrderStatus $status): string
    {
        return mb_strtolower($status->label());
    }
}
