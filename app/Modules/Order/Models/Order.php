<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Order\Enums\FulfilmentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Refund;
use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A placed order. Totals, items and addresses are snapshots (decision A7). Change the
 * status only through OrderLifecycleService or the payment services.
 */
#[Fillable([
    'number', 'shopper_account_id', 'status', 'payment_status', 'fulfilment_status', 'payment_method',
    'currency', 'subtotal', 'discount_total', 'shipping_total', 'taxable_total', 'cgst_total', 'sgst_total',
    'igst_total', 'tax_total', 'grand_total', 'refunded_total', 'supply_type', 'place_of_supply_state_code',
    'seller_state_code', 'prices_include_gst', 'shipping_method_id', 'shipping_method_code',
    'shipping_method_name', 'shipping_gst_rate', 'shipping_tax', 'coupon_id', 'coupon_code',
    'idempotency_key', 'request_hash', 'reservation_expires_at', 'placed_at', 'paid_at', 'cancelled_at',
    'cancellation_reason',
])]
class Order extends Model
{
    use HasUuid;

    protected $hidden = ['idempotency_key', 'request_hash'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'fulfilment_status' => FulfilmentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'taxable_total' => 'decimal:2',
            'cgst_total' => 'decimal:2',
            'sgst_total' => 'decimal:2',
            'igst_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'refunded_total' => 'decimal:2',
            'shipping_gst_rate' => 'decimal:2',
            'shipping_tax' => 'decimal:2',
            'prices_include_gst' => 'boolean',
            'reservation_expires_at' => 'datetime',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function shopper(): BelongsTo
    {
        return $this->belongsTo(ShopperAccount::class, 'shopper_account_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    public function shippingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', OrderAddress::SHIPPING);
    }

    public function billingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', OrderAddress::BILLING);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->orderBy('id');
    }

    public function isCashOnDelivery(): bool
    {
        return $this->payment_method === 'cod';
    }

    /** Grand total in paise. */
    public function grandTotalPaise(): int
    {
        return (int) round((float) $this->grand_total * 100);
    }

    /**
     * variant id => quantity, for StockService.
     *
     * @return array<int, int>
     */
    public function stockQuantities(): array
    {
        return $this->items->whereNotNull('variant_id')
            ->groupBy('variant_id')
            ->map(fn ($items) => (int) $items->sum('quantity'))
            ->all();
    }
}
