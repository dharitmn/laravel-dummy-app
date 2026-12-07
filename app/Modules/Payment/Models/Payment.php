<?php

declare(strict_types=1);

namespace App\Modules\Payment\Models;

use App\Modules\Order\Models\Order;
use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One payment attempt at a gateway (or a cash on delivery collection). Change it only
 * through PaymentService and RefundService.
 */
#[Fillable([
    'order_id', 'gateway', 'gateway_order_id', 'gateway_payment_id', 'amount', 'currency', 'status', 'method',
    'error_code', 'error_description', 'raw', 'captured_at',
])]
class Payment extends Model
{
    use HasUuid;

    public const CREATED = 'created';

    public const CAPTURED = 'captured';

    public const FAILED = 'failed';

    public const REFUNDED = 'refunded';

    public const PARTIALLY_REFUNDED = 'partially_refunded';

    protected $hidden = ['raw'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'raw' => 'array',
            'captured_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function amountPaise(): int
    {
        return (int) round((float) $this->amount * 100);
    }

    public function isCaptured(): bool
    {
        return in_array($this->status, [self::CAPTURED, self::PARTIALLY_REFUNDED, self::REFUNDED], true);
    }

    /** Paise refunded or being refunded (failed refunds do not count). */
    public function refundedPaise(): int
    {
        return (int) $this->refunds()->where('status', '!=', Refund::FAILED)->get()
            ->sum(fn (Refund $refund) => (int) round((float) $refund->amount * 100));
    }
}
