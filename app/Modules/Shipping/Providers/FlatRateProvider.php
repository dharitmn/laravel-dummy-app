<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Providers;

use App\Modules\Shipping\Contracts\ShippingProvider;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Support\ShippingContext;

/**
 * The method's rate, or free once the subtotal reaches free_over_amount.
 */
class FlatRateProvider implements ShippingProvider
{
    public function charge(ShippingMethod $method, ShippingContext $context): ?int
    {
        if ($method->free_over_amount !== null && $context->subtotalPaise >= self::paise($method->free_over_amount)) {
            return 0;
        }

        return self::paise($method->rate);
    }

    private static function paise(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
