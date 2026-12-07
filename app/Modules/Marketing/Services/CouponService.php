<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Marketing\Enums\CouponType;
use App\Modules\Marketing\Exceptions\CouponRuleViolation;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Marketing\Models\CouponUsage;

/**
 * Coupon rules. Money in paise. The discount is on the goods subtotal only (not shipping)
 * and never exceeds it.
 */
class CouponService
{
    /**
     * The coupon and its discount for this shopper and subtotal, or a CouponRuleViolation
     * explaining why it cannot be used. $lock re-reads the coupon FOR UPDATE (checkout).
     *
     * @return array{coupon: Coupon, discount: int}
     */
    public function evaluate(string $code, ShopperAccount $shopper, int $subtotalPaise, bool $lock = false): array
    {
        $coupon = Coupon::query()
            ->where('code', Coupon::normalise($code))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if ($coupon === null || ! $coupon->is_active) {
            throw new CouponRuleViolation('This coupon code is not valid.');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            throw new CouponRuleViolation('This coupon is not active yet.');
        }

        if ($coupon->ends_at !== null && $coupon->ends_at->isPast()) {
            throw new CouponRuleViolation('This coupon has expired.');
        }

        $minimum = self::paise($coupon->min_subtotal);
        if ($minimum > 0 && $subtotalPaise < $minimum) {
            throw new CouponRuleViolation('Add ₹'.number_format($minimum / 100, 2).' or more to your cart to use this coupon.');
        }

        if ($coupon->usage_limit !== null && $coupon->usages()->count() >= $coupon->usage_limit) {
            throw new CouponRuleViolation('This coupon has been fully used.');
        }

        if ($coupon->per_customer_limit !== null
            && $coupon->usages()->where('shopper_account_id', $shopper->id)->count() >= $coupon->per_customer_limit) {
            throw new CouponRuleViolation('You have already used this coupon.');
        }

        return ['coupon' => $coupon, 'discount' => $this->discount($coupon, $subtotalPaise)];
    }

    public function discount(Coupon $coupon, int $subtotalPaise): int
    {
        $discount = match ($coupon->type) {
            CouponType::Percent => intdiv($subtotalPaise * (int) round((float) $coupon->value * 100), 10000),
            CouponType::Fixed => self::paise($coupon->value),
        };

        if ($coupon->max_discount !== null) {
            $discount = min($discount, self::paise($coupon->max_discount));
        }

        return max(0, min($discount, $subtotalPaise));
    }

    /**
     * Records the use of a coupon by an order. Call inside the checkout transaction after
     * evaluate(..., lock: true).
     */
    public function redeem(Coupon $coupon, ShopperAccount $shopper, int $orderId, int $discountPaise): CouponUsage
    {
        return CouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'shopper_account_id' => $shopper->id,
            'order_id' => $orderId,
            'discount' => number_format($discountPaise / 100, 2, '.', ''),
        ]);
    }

    /**
     * Gives the use back when an order is cancelled before it ships.
     */
    public function release(int $orderId): void
    {
        CouponUsage::query()->where('order_id', $orderId)->delete();
    }

    private static function paise(mixed $amount): int
    {
        return $amount === null ? 0 : (int) round((float) $amount * 100);
    }
}
