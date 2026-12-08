<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Support\CartLine;
use App\Modules\Checkout\Enums\PaymentChoice;
use App\Modules\Checkout\Exceptions\CheckoutRuleViolation;
use App\Modules\Checkout\Support\Quote;
use App\Modules\Checkout\Support\QuoteLine;
use App\Modules\Marketing\Services\CouponService;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\Shipping\Support\ShippingContext;
use Illuminate\Support\Collection;

/**
 * Prices a cart for checkout: catalogue prices, coupon, shipping and GST (decisions A7,
 * D3, D6). Used by POST /checkout/quote and again, under lock, by order placement. The
 * client never sends prices or totals.
 */
class PricingService
{
    public function __construct(
        protected TaxService $tax,
        protected CouponService $coupons,
        protected ShippingService $shipping,
        protected SettingsService $settings,
    ) {
    }

    /**
     * @param  Collection<int, CartLine>  $cartLines
     */
    public function quote(
        ShopperAccount $shopper,
        Collection $cartLines,
        ShopperAddress $shippingAddress,
        ?ShopperAddress $billingAddress,
        string $shippingMethodCode,
        ?string $couponCode = null,
        ?PaymentChoice $payment = null,
        bool $lockCoupon = false,
        string $currency = 'INR',
    ): Quote {
        if ($cartLines->isEmpty()) {
            throw new CheckoutRuleViolation('Your cart is empty.');
        }

        if ($cartLines->contains(fn (CartLine $line) => ! $line->isPurchasable())) {
            throw new CheckoutRuleViolation('Some items in your cart are no longer available in the quantity chosen. Review your cart.');
        }

        $supplyType = $this->tax->supplyType($shippingAddress->state_code);

        $subtotals = $cartLines->map(fn (CartLine $line) => $line->lineTotalPaise())->values()->all();
        $subtotal = array_sum($subtotals);

        $coupon = null;
        $discount = 0;
        if (filled($couponCode)) {
            ['coupon' => $coupon, 'discount' => $discount] = $this->coupons->evaluate($couponCode, $shopper, $subtotal, $lockCoupon);
        }
        $allocated = self::allocate($discount, $subtotals);

        $lines = $cartLines->values()->map(function (CartLine $line, int $i) use ($subtotals, $allocated, $supplyType) {
            $variant = $line->variant;

            return new QuoteLine(
                $variant,
                $line->quantity(),
                (int) $line->unitPricePaise(),
                $subtotals[$i],
                $allocated[$i],
                $this->tax->forGoods($subtotals[$i] - $allocated[$i], (string) $variant->product->hsnCode->gst_rate, $supplyType),
            );
        })->all();

        ['method' => $method, 'charge' => $charge] = $this->shipping->quote(
            $shippingMethodCode,
            $this->shippingContext($cartLines, $shippingAddress, $subtotal - $discount),
        );
        $shippingTax = $this->tax->forShipping($charge, $supplyType);

        $grandTotal = array_sum(array_map(fn (QuoteLine $line) => $line->total(), $lines)) + $shippingTax->total();
        $codAvailable = $this->codAvailable($method->is_cod_available, $grandTotal);

        if ($payment === PaymentChoice::Cod && ! $codAvailable) {
            throw new CheckoutRuleViolation('Cash on delivery is not available for this order.');
        }

        return new Quote(
            $lines, $currency, $supplyType, $shippingAddress->state_code, $this->tax->pricesIncludeGst(),
            $shippingAddress, $billingAddress ?? $shippingAddress, $method, $charge, $shippingTax,
            $coupon, $discount, $codAvailable, $payment,
        );
    }

    /**
     * Shipping methods that can deliver these cart lines to $address, before any coupon,
     * each as [method, charge in paise]. The checkout page lists them; quote() checks the
     * chosen one again with the discount applied.
     *
     * @param  Collection<int, CartLine>  $cartLines
     * @return Collection<int, array{method: \App\Modules\Shipping\Models\ShippingMethod, charge: int}>
     */
    public function shippingOptions(Collection $cartLines, ShopperAddress $address): Collection
    {
        $purchasable = $cartLines->filter(fn (CartLine $line) => $line->isPurchasable());
        $subtotal = (int) $purchasable->sum(fn (CartLine $line) => $line->lineTotalPaise());

        return $this->shipping->options($this->shippingContext($purchasable, $address, $subtotal));
    }

    /**
     * @param  Collection<int, CartLine>  $cartLines
     */
    protected function shippingContext(Collection $cartLines, ShopperAddress $address, int $orderValue): ShippingContext
    {
        $weight = (int) $cartLines->sum(fn (CartLine $line) => (int) $line->variant->weight_grams * $line->quantity());

        return new ShippingContext($orderValue, $address->state_code, $address->postal_code, $weight);
    }

    public function codAvailable(bool $methodAllowsCod, int $grandTotal): bool
    {
        if (! $methodAllowsCod || ! (bool) $this->settings->get('payments.cod_enabled', false)) {
            return false;
        }

        $max = trim((string) $this->settings->get('payments.cod_max_order_value', ''));

        return $max === '' || $grandTotal <= (int) round((float) $max * 100);
    }

    /**
     * Splits $amount across lines in proportion to $weights (largest remainder), so the
     * parts add up exactly.
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    public static function allocate(int $amount, array $weights): array
    {
        $total = array_sum($weights);

        if ($amount === 0 || $total === 0) {
            return array_fill(0, count($weights), 0);
        }

        $parts = [];
        $remainders = [];
        foreach ($weights as $i => $weight) {
            $parts[$i] = intdiv($amount * $weight, $total);
            $remainders[$i] = ($amount * $weight) % $total;
        }

        arsort($remainders);
        $left = $amount - array_sum($parts);
        foreach (array_keys($remainders) as $i) {
            if ($left-- <= 0) {
                break;
            }
            $parts[$i]++;
        }

        return array_values($parts);
    }
}
