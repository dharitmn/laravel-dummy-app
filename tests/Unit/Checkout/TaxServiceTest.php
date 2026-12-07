<?php

namespace Tests\Unit\Checkout;

use App\Modules\Checkout\Services\PricingService;
use App\Modules\Checkout\Services\TaxService;
use App\Modules\Settings\Services\SettingsService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Phase 4 task 4.4: GST arithmetic in paise (decision D6).
 */
class TaxServiceTest extends TestCase
{
    private function tax(): TaxService
    {
        return new TaxService(Mockery::mock(SettingsService::class));
    }

    /**
     * @return array<string, array{int, string, string, bool, int, int, int, int}>
     */
    public static function cases(): array
    {
        // amount, rate, supply, inclusive => taxable, cgst, sgst, igst
        return [
            'inclusive intra 18%' => [11800, '18.00', 'intra', true, 10000, 900, 900, 0],
            'inclusive inter 18%' => [11800, '18.00', 'inter', true, 10000, 0, 0, 1800],
            'exclusive intra 5%' => [10000, '5.00', 'intra', false, 10000, 250, 250, 0],
            'exclusive inter 12%' => [10000, '12.00', 'inter', false, 10000, 0, 0, 1200],
            'zero rate' => [9999, '0.00', 'intra', true, 9999, 0, 0, 0],
            // 999.00 at 5% inclusive: 951.43 taxable; CGST = SGST = 23.79; total stays 999.00.
            'inclusive intra rounding' => [99900, '5.00', 'intra', true, 95142, 2379, 2379, 0],
            'inclusive inter rounding' => [99900, '5.00', 'inter', true, 95143, 0, 0, 4757],
        ];
    }

    #[DataProvider('cases')]
    public function test_gst_split(int $amount, string $rate, string $supply, bool $inclusive, int $taxable, int $cgst, int $sgst, int $igst): void
    {
        $result = $this->tax()->calculate($amount, $rate, $supply, $inclusive);

        $this->assertSame([$taxable, $cgst, $sgst, $igst], [$result->taxable, $result->cgst, $result->sgst, $result->igst]);
        $this->assertSame($result->cgst, $result->sgst);

        if ($inclusive) {
            $this->assertSame($amount, $result->total(), 'An inclusive price keeps its total.');
        }
    }

    public function test_discounts_are_allocated_exactly(): void
    {
        $this->assertSame([334, 333, 333], PricingService::allocate(1000, [100, 100, 100]));
        $this->assertSame([0, 0], PricingService::allocate(0, [500, 500]));
        $this->assertSame([250, 750], PricingService::allocate(1000, [1000, 3000]));
        $this->assertSame(12345, array_sum(PricingService::allocate(12345, [777, 3, 9999, 1])));
    }

    protected function tearDown(): void
    {
        Mockery::close();
    }
}
