<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Resources;

use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderAddress;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Order\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as the shopper sees it. Lists load items only; the detail adds addresses and
 * the status timeline.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $money = fn ($value) => number_format((float) $value, 2, '.', '');

        return [
            'id' => $this->uuid,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'fulfilment_status' => $this->fulfilment_status->value,
            'payment_method' => $this->isCashOnDelivery() ? 'cod' : 'online',
            'currency' => $this->currency,
            'subtotal' => $money($this->subtotal),
            'discount_total' => $money($this->discount_total),
            'shipping_total' => $money($this->shipping_total),
            'taxable_total' => $money($this->taxable_total),
            'cgst_total' => $money($this->cgst_total),
            'sgst_total' => $money($this->sgst_total),
            'igst_total' => $money($this->igst_total),
            'tax_total' => $money($this->tax_total),
            'grand_total' => $money($this->grand_total),
            'refunded_total' => $money($this->refunded_total),
            'supply_type' => $this->supply_type,
            'shipping_method' => ['code' => $this->shipping_method_code, 'name' => $this->shipping_method_name],
            'coupon_code' => $this->coupon_code,
            'can_cancel' => $this->status->shopperCanCancel(),
            // Set once the order has shipped; GET orders/{id}/invoice returns the invoice.
            'invoice_number' => $this->whenLoaded('invoice', fn () => $this->invoice?->number),
            'payment_due_by' => $this->reservation_expires_at?->toIso8601String(),
            'placed_at' => $this->placed_at->toIso8601String(),
            'items' => $this->items->map(fn (OrderItem $item) => [
                'product_name' => $item->product_name,
                'variant_label' => $item->variant_label,
                'sku' => $item->sku,
                'hsn_code' => $item->hsn_code,
                'gst_rate' => $money($item->gst_rate),
                'quantity' => $item->quantity,
                'unit_price' => $money($item->unit_price),
                'discount' => $money($item->discount),
                'taxable_value' => $money($item->taxable_value),
                'cgst' => $money($item->cgst_amount),
                'sgst' => $money($item->sgst_amount),
                'igst' => $money($item->igst_amount),
                'line_total' => $money($item->line_total),
            ])->all(),
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->mapWithKeys(fn (OrderAddress $address) => [
                $address->type => $address->only([
                    'recipient_name', 'phone', 'line1', 'line2', 'landmark', 'city', 'state_code', 'state_name',
                    'postal_code', 'country', 'gstin',
                ]),
            ])->all()),
            // Carrier and tracking once the order has shipped (Phase 7, for order tracking).
            'shipment' => $this->whenLoaded('shipment', fn () => [
                'carrier' => $this->shipment->carrier,
                'tracking_number' => $this->shipment->tracking_number,
                'tracking_url' => $this->shipment->tracking_url,
                'shipped_at' => $this->shipment->shipped_at?->toIso8601String(),
                'delivered_at' => $this->shipment->delivered_at?->toIso8601String(),
            ]),
            'timeline' => $this->whenLoaded('histories', fn () => $this->histories->map(fn (OrderStatusHistory $history) => [
                'status' => $history->to_status,
                'note' => $history->note,
                'at' => $history->created_at?->toIso8601String(),
            ])->all()),
        ];
    }
}
