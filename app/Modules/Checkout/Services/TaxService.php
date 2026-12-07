<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Services;

use App\Modules\Checkout\Exceptions\CheckoutRuleViolation;
use App\Modules\Checkout\Support\TaxBreakdown;
use App\Modules\Settings\Services\SettingsService;

/**
 * GST (decision D6). Intra-state supply (place of supply = seller state) splits the rate
 * into CGST and SGST at half each; inter-state supply charges IGST at the full rate.
 * Rates come from hsn_codes and settings, never from code. All money in integer paise.
 *
 * Catalogue prices include GST when tax.prices_include_gst is on (A12): the tax is then
 * taken out of the amount and the line total does not change. Otherwise it is added.
 * CGST and SGST are always equal; rounding is absorbed by the taxable value.
 */
class TaxService
{
    public const INTRA = 'intra';

    public const INTER = 'inter';

    public function __construct(protected SettingsService $settings)
    {
    }

    public function sellerStateCode(): string
    {
        $state = (string) $this->settings->get('store.state_code', '');

        if ($state === '' || ! array_key_exists($state, config('india.gst_states'))) {
            throw new CheckoutRuleViolation('Checkout is not available yet: the store state is not set up.');
        }

        return $state;
    }

    public function supplyType(string $placeOfSupplyStateCode): string
    {
        return $placeOfSupplyStateCode === $this->sellerStateCode() ? self::INTRA : self::INTER;
    }

    public function pricesIncludeGst(): bool
    {
        return (bool) $this->settings->get('tax.prices_include_gst', true);
    }

    /**
     * GST rate for shipping charges, or null when shipping is not taxed (A12 default).
     */
    public function shippingRate(): ?string
    {
        $rate = trim((string) $this->settings->get('tax.shipping_gst_rate', ''));

        return $rate === '' ? null : self::normaliseRate($rate);
    }

    /**
     * GST on a goods line. $amount is the line amount after discount, in paise, as priced
     * in the catalogue (inclusive or exclusive per the setting).
     */
    public function forGoods(int $amount, string $rate, string $supplyType): TaxBreakdown
    {
        return $this->calculate($amount, self::normaliseRate($rate), $supplyType, $this->pricesIncludeGst());
    }

    /**
     * GST on a shipping charge. Shipping charges are entered without GST, so tax is added.
     */
    public function forShipping(int $charge, string $supplyType): TaxBreakdown
    {
        $rate = $this->shippingRate();

        return $rate === null
            ? new TaxBreakdown($charge, 0, 0, 0, '0.00')
            : $this->calculate($charge, $rate, $supplyType, false);
    }

    public function calculate(int $amount, string $rate, string $supplyType, bool $inclusive): TaxBreakdown
    {
        // Rate in hundredths of a percent: 18.00 % -> 1800.
        $bp = (int) round((float) $rate * 100);

        if ($bp === 0 || $amount === 0) {
            return new TaxBreakdown($amount, 0, 0, 0, $rate);
        }

        $taxable = $inclusive ? self::div($amount * 10000, 10000 + $bp) : $amount;

        if ($supplyType === self::INTRA) {
            $half = self::div($taxable * $bp, 20000);

            return new TaxBreakdown($inclusive ? $amount - 2 * $half : $taxable, $half, $half, 0, $rate);
        }

        $igst = $inclusive ? $amount - $taxable : self::div($taxable * $bp, 10000);

        return new TaxBreakdown($taxable, 0, 0, $igst, $rate);
    }

    public static function normaliseRate(string|float $rate): string
    {
        return number_format((float) $rate, 2, '.', '');
    }

    /** Integer division rounded half up (amounts are never negative). */
    private static function div(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }
}
