<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Modules\Marketing\Enums\CouponType;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'code', 'description', 'type', 'value', 'min_subtotal', 'max_discount', 'usage_limit',
    'per_customer_limit', 'starts_at', 'ends_at', 'is_active',
])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_customer_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): CouponFactory
    {
        return CouponFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'type', 'value', 'min_subtotal', 'max_discount', 'usage_limit', 'per_customer_limit', 'starts_at', 'ends_at', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('marketing');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    /** Codes are stored the way lookups normalise them, so any case typed matches. */
    protected function code(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : self::normalise($value));
    }

    public static function normalise(string $code): string
    {
        return strtoupper(trim($code));
    }
}
