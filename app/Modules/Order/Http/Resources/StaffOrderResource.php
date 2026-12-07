<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Resources;

use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderStatusHistory;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Refund;
use Illuminate\Http\Request;

/**
 * An order as staff see it: the shopper's view plus the customer, payments, refunds,
 * shipment, who changed what, and the statuses it can move to next.
 *
 * @mixin Order
 */
class StaffOrderResource extends OrderResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $money = fn ($value) => number_format((float) $value, 2, '.', '');

        return array_merge(parent::toArray($request), [
            'payment_gateway' => $this->payment_method,
            'customer' => $this->whenLoaded('shopper', fn () => $this->shopper ? [
                'id' => $this->shopper->uuid,
                'name' => $this->shopper->name,
                'email' => $this->shopper->email,
                'phone' => $this->shopper->phone,
            ] : null),
            'next_statuses' => array_map(fn ($status) => $status->value, $this->status->staffTransitions()),
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'invoice_number' => $this->whenLoaded('invoice', fn () => $this->invoice?->number),
            'shipment' => $this->whenLoaded('shipment', fn () => $this->shipment?->only(['carrier', 'tracking_number', 'tracking_url']) + [
                'shipped_at' => $this->shipment?->shipped_at?->toIso8601String(),
                'delivered_at' => $this->shipment?->delivered_at?->toIso8601String(),
            ]),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn (Payment $payment) => [
                'id' => $payment->uuid,
                'gateway' => $payment->gateway,
                'gateway_payment_id' => $payment->gateway_payment_id,
                'amount' => $money($payment->amount),
                'status' => $payment->status,
                'method' => $payment->method,
                'error' => $payment->error_description,
                'captured_at' => $payment->captured_at?->toIso8601String(),
            ])->all()),
            'refunds' => $this->whenLoaded('refunds', fn () => $this->refunds->map(fn (Refund $refund) => [
                'id' => $refund->uuid,
                'amount' => $money($refund->amount),
                'reason' => $refund->reason,
                'status' => $refund->status,
                'error' => $refund->error,
                'processed_at' => $refund->processed_at?->toIso8601String(),
            ])->all()),
            'history' => $this->whenLoaded('histories', fn () => $this->histories->map(fn (OrderStatusHistory $history) => [
                'from' => $history->from_status,
                'to' => $history->to_status,
                'actor' => $history->actor,
                'user' => $history->user?->name,
                'note' => $history->note,
                'at' => $history->created_at?->toIso8601String(),
            ])->all()),
        ]);
    }
}
