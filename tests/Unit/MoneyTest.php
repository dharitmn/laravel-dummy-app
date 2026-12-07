<?php

namespace Tests\Unit;

use App\Modules\Shared\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_inr_uses_indian_digit_grouping(): void
    {
        $this->assertSame('₹0.00', Money::format('0', 'INR'));
        $this->assertSame('₹999.50', Money::format('999.5', 'INR'));
        $this->assertSame('₹1,000.00', Money::format(1000, 'INR'));
        $this->assertSame('₹12,34,567.89', Money::format('1234567.89', 'INR'));
        $this->assertSame('₹1,00,00,000.00', Money::format('10000000', 'INR'));
        $this->assertSame('-₹1,50,000.00', Money::format('-150000', 'INR'));
        $this->assertSame('—', Money::format(null, 'INR'));
    }

    public function test_other_currencies_use_thousands_grouping(): void
    {
        $this->assertSame('$1,234,567.89', Money::format('1234567.89', 'USD'));
        $this->assertSame('AED 1,000.00', Money::format('1000', 'AED'));
    }

    public function test_percentages_drop_trailing_zeros(): void
    {
        $this->assertSame('18%', Money::percent('18.00'));
        $this->assertSame('0.25%', Money::percent('0.25'));
        $this->assertSame('0%', Money::percent('0.00'));
    }
}
