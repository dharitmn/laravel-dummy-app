<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Support;

/**
 * GST on one amount, in paise. taxable + cgst + sgst + igst = total.
 */
final class TaxBreakdown
{
    public function __construct(
        public readonly int $taxable,
        public readonly int $cgst,
        public readonly int $sgst,
        public readonly int $igst,
        public readonly string $rate,
    ) {
    }

    public function tax(): int
    {
        return $this->cgst + $this->sgst + $this->igst;
    }

    public function total(): int
    {
        return $this->taxable + $this->tax();
    }
}
