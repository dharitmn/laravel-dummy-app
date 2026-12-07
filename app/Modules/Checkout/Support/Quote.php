<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Support;

use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Checkout\Enums\PaymentChoice;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Shipping\Models\ShippingMethod;

/**
 * A fully priced checkout, computed on the server (decision A7). Money in paise.
 */
final class Quote
{
    /**
     * @param  list<QuoteLine>  $lines
     */
    public function __construct(
        public readonly array $lines,
        public readonly string $currency,
        public readonly string $supplyType,
        public readonly string $placeOfSupply,
        public readonly bool $pricesIncludeGst,
        public readonly ShopperAddress $shippingAddress,
        public readonly ShopperAddress $billingAddress,
        public readonly ShippingMethod $shippingMethod,
        public readonly int $shippingCharge,
        public readonly TaxBreakdown $shippingTax,
        public readonly ?Coupon $coupon,
        public readonly int $discount,
        public readonly bool $codAvailable,
        public readonly ?PaymentChoice $paymentChoice,
    ) {
    }

    public function subtotal(): int
    {
        return array_sum(array_map(fn (QuoteLine $line) => $line->subtotal, $this->lines));
    }

    public function taxableTotal(): int
    {
        return array_sum(array_map(fn (QuoteLine $line) => $line->tax->taxable, $this->lines)) + $this->shippingTax->taxable;
    }

    public function cgstTotal(): int
    {
        return array_sum(array_map(fn (QuoteLine $line) => $line->tax->cgst, $this->lines)) + $this->shippingTax->cgst;
    }

    public function sgstTotal(): int
    {
        return array_sum(array_map(fn (QuoteLine $line) => $line->tax->sgst, $this->lines)) + $this->shippingTax->sgst;
    }

    public function igstTotal(): int
    {
        return array_sum(array_map(fn (QuoteLine $line) => $line->tax->igst, $this->lines)) + $this->shippingTax->igst;
    }

    public function taxTotal(): int
    {
        return $this->cgstTotal() + $this->sgstTotal() + $this->igstTotal();
    }

    public function grandTotal(): int
    {
        return array_sum(array_map(fn (QuoteLine $line) => $line->total(), $this->lines)) + $this->shippingTax->total();
    }

    public static function money(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $m = fn (int $paise) => self::money($paise);

        return [
            'currency' => $this->currency,
            'supply_type' => $this->supplyType,
            'place_of_supply' => $this->placeOfSupply,
            'prices_include_gst' => $this->pricesIncludeGst,
            'items' => array_map(fn (QuoteLine $line) => [
                'variant_id' => $line->variant->uuid,
                'product_name' => $line->variant->product->name,
                'variant_label' => $line->variant->label(),
                'sku' => $line->variant->sku,
                'hsn_code' => $line->variant->product->hsnCode->code,
                'gst_rate' => $line->tax->rate,
                'quantity' => $line->quantity,
                'unit_price' => $m($line->unitPrice),
                'subtotal' => $m($line->subtotal),
                'discount' => $m($line->discount),
                'taxable_value' => $m($line->tax->taxable),
                'cgst' => $m($line->tax->cgst),
                'sgst' => $m($line->tax->sgst),
                'igst' => $m($line->tax->igst),
                'line_total' => $m($line->total()),
            ], $this->lines),
            'shipping' => [
                'method' => $this->shippingMethod->code,
                'name' => $this->shippingMethod->name,
                'charge' => $m($this->shippingCharge),
                'gst_rate' => $this->shippingTax->rate,
                'tax' => $m($this->shippingTax->tax()),
            ],
            'coupon' => $this->coupon ? ['code' => $this->coupon->code, 'discount' => $m($this->discount)] : null,
            'subtotal' => $m($this->subtotal()),
            'discount_total' => $m($this->discount),
            'shipping_total' => $m($this->shippingCharge),
            'taxable_total' => $m($this->taxableTotal()),
            'cgst_total' => $m($this->cgstTotal()),
            'sgst_total' => $m($this->sgstTotal()),
            'igst_total' => $m($this->igstTotal()),
            'tax_total' => $m($this->taxTotal()),
            'grand_total' => $m($this->grandTotal()),
            'payment' => [
                'method' => $this->paymentChoice?->value,
                'cod_available' => $this->codAvailable,
            ],
        ];
    }
}
