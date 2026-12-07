<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Contracts;

use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Support\ShippingContext;

/**
 * Prices one shipping method for one order (decision D6). Courier integrations implement
 * this later and are registered under their driver name in config('shop.shipping_drivers').
 */
interface ShippingProvider
{
    /**
     * The charge in paise, or null when the method cannot ship this order.
     */
    public function charge(ShippingMethod $method, ShippingContext $context): ?int;
}
