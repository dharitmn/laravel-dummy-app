<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Support;

/**
 * What a shipping provider needs to price a shipment. Money in paise.
 */
final class ShippingContext
{
    public function __construct(
        public readonly int $subtotalPaise,
        public readonly ?string $stateCode = null,
        public readonly ?string $postalCode = null,
        public readonly int $weightGrams = 0,
    ) {
    }
}
