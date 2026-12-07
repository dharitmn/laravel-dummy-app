<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Support;

use App\Modules\Catalog\Models\ProductVariant;

/**
 * One priced order line, in paise. subtotal = unitPrice * quantity; tax is on
 * subtotal - discount.
 */
final class QuoteLine
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly int $quantity,
        public readonly int $unitPrice,
        public readonly int $subtotal,
        public readonly int $discount,
        public readonly TaxBreakdown $tax,
    ) {
    }

    public function total(): int
    {
        return $this->tax->total();
    }
}
