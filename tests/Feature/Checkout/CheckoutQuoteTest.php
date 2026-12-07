<?php

namespace Tests\Feature\Checkout;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 task 4.4: checkout quote with GST, shipping and coupons, all priced on the server.
 */
class CheckoutQuoteTest extends TestCase
{
    use RefreshDatabase;

    private ShopperAccount $shopper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\SettingsSeeder::class);
        app(SettingsService::class)->update(['store.state_code' => '24', 'tax.prices_include_gst' => '1']);
        $this->shopper = ShopperAccount::factory()->create();
        ShippingMethod::query()->create(['name' => 'Standard', 'code' => 'standard', 'rate' => '50.00', 'free_over_amount' => '1000.00']);
    }

    private function inCart(string $price, string $gst, int $quantity = 1): ProductVariant
    {
        $hsn = HsnCode::factory()->create(['gst_rate' => $gst]);
        $variant = Product::factory()->published()->withVariant(['price' => $price])->create(['hsn_code_id' => $hsn->id])->variants()->sole();
        app(StockService::class)->adjust($variant, 20, AdjustmentReason::Received);

        [$cart] = app(CartService::class)->findOrCreate($this->shopper, null);
        app(CartService::class)->add($cart, $variant, $quantity);

        return $variant;
    }

    private function address(string $state): ShopperAddress
    {
        return ShopperAddress::factory()->for($this->shopper, 'shopper')->inState($state)->create();
    }

    private function quote(array $body)
    {
        return $this->actingAsShopperToken($this->shopper)->postJson('/api/v1/checkout/quote', $body);
    }

    public function test_intra_state_quote_splits_gst_into_cgst_and_sgst(): void
    {
        $this->inCart('590.00', '18.00', 2); // 1180.00 inclusive of 18% GST
        $address = $this->address('24');

        $this->quote(['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard'])
            ->assertOk()
            ->assertJsonPath('data.supply_type', 'intra')
            ->assertJsonPath('data.subtotal', '1180.00')
            ->assertJsonPath('data.items.0.taxable_value', '1000.00')
            ->assertJsonPath('data.items.0.cgst', '90.00')
            ->assertJsonPath('data.items.0.sgst', '90.00')
            ->assertJsonPath('data.items.0.igst', '0.00')
            ->assertJsonPath('data.shipping_total', '0.00') // free over 1000
            ->assertJsonPath('data.tax_total', '180.00')
            ->assertJsonPath('data.grand_total', '1180.00');
    }

    public function test_inter_state_quote_charges_igst_and_shipping_below_the_free_threshold(): void
    {
        $this->inCart('118.00', '18.00');
        $address = $this->address('27');

        $this->quote(['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard'])
            ->assertOk()
            ->assertJsonPath('data.supply_type', 'inter')
            ->assertJsonPath('data.place_of_supply', '27')
            ->assertJsonPath('data.igst_total', '18.00')
            ->assertJsonPath('data.cgst_total', '0.00')
            ->assertJsonPath('data.shipping_total', '50.00')
            ->assertJsonPath('data.grand_total', '168.00');
    }

    public function test_exclusive_prices_add_gst_and_shipping_gst_follows_the_setting(): void
    {
        app(SettingsService::class)->update(['tax.prices_include_gst' => '0', 'tax.shipping_gst_rate' => '18']);
        $this->inCart('100.00', '5.00');
        $address = $this->address('24');

        $this->quote(['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard'])
            ->assertOk()
            ->assertJsonPath('data.items.0.taxable_value', '100.00')
            ->assertJsonPath('data.items.0.cgst', '2.50')
            ->assertJsonPath('data.items.0.line_total', '105.00')
            ->assertJsonPath('data.shipping.tax', '9.00')
            ->assertJsonPath('data.tax_total', '14.00')
            ->assertJsonPath('data.grand_total', '164.00'); // 105 + 50 + 9
    }

    public function test_a_coupon_lowers_the_taxable_value(): void
    {
        Coupon::factory()->create(['code' => 'TENOFF', 'type' => 'percent', 'value' => '10.00']);
        $this->inCart('1180.00', '18.00');
        $address = $this->address('24');

        $this->quote(['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard', 'coupon_code' => 'tenoff'])
            ->assertOk()
            ->assertJsonPath('data.coupon.code', 'TENOFF')
            ->assertJsonPath('data.discount_total', '118.00')
            ->assertJsonPath('data.items.0.taxable_value', '900.00')
            ->assertJsonPath('data.tax_total', '162.00')
            ->assertJsonPath('data.shipping_total', '0.00')
            ->assertJsonPath('data.grand_total', '1062.00');
    }

    public function test_coupon_rules(): void
    {
        $this->inCart('500.00', '18.00');
        $address = $this->address('24');
        Coupon::factory()->create(['code' => 'BIG', 'min_subtotal' => '1000.00']);
        Coupon::factory()->create(['code' => 'OLD', 'ends_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'OFF', 'is_active' => false]);
        Coupon::factory()->fixed('900.00')->create(['code' => 'HUGE']);
        Coupon::factory()->create(['code' => 'CAPPED', 'value' => '50.00', 'max_discount' => '100.00']);

        $apply = fn (string $code) => $this->actingAsShopperToken($this->shopper)->postJson('/api/v1/coupons/apply', ['code' => $code]);

        $apply('BIG')->assertUnprocessable()->assertJsonPath('message', 'Add ₹1,000.00 or more to your cart to use this coupon.');
        $apply('OLD')->assertUnprocessable()->assertJsonPath('message', 'This coupon has expired.');
        $apply('OFF')->assertUnprocessable()->assertJsonPath('message', 'This coupon code is not valid.');
        $apply('NOPE')->assertUnprocessable();
        // A fixed discount never exceeds the subtotal; a percentage is capped.
        $apply('HUGE')->assertOk()->assertJsonPath('data.discount', '500.00');
        $apply('capped')->assertOk()->assertJsonPath('data.discount', '100.00');
    }

    public function test_cod_availability_follows_settings_and_the_method(): void
    {
        $this->inCart('500.00', '18.00');
        $address = $this->address('24');
        $body = ['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard'];

        $this->quote($body)->assertJsonPath('data.payment.cod_available', true);
        $this->quote([...$body, 'payment_method' => 'cod'])->assertOk()->assertJsonPath('data.payment.method', 'cod');

        app(SettingsService::class)->update(['payments.cod_max_order_value' => '400']);
        $this->quote($body)->assertJsonPath('data.payment.cod_available', false);
        $this->quote([...$body, 'payment_method' => 'cod'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cash on delivery is not available for this order.');
    }

    public function test_quote_refuses_bad_input(): void
    {
        $address = $this->address('24');
        $others = ShopperAddress::factory()->create();

        $this->quote(['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Your cart is empty.');

        $this->inCart('100.00', '5.00');

        $this->quote(['shipping_address_id' => $others->uuid, 'shipping_method' => 'standard'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('shipping_address_id');

        $this->quote(['shipping_address_id' => $address->uuid, 'shipping_method' => 'teleport'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This shipping method is not available for your order.');
    }

    public function test_quote_needs_the_store_state(): void
    {
        app(SettingsService::class)->update(['store.state_code' => '']);
        $this->inCart('100.00', '5.00');

        $this->quote(['shipping_address_id' => $this->address('24')->uuid, 'shipping_method' => 'standard'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Checkout is not available yet: the store state is not set up.');
    }

    public function test_quote_refuses_a_cart_with_problems(): void
    {
        $variant = $this->inCart('100.00', '5.00', 3);
        app(StockService::class)->adjust($variant, -19, AdjustmentReason::Damaged);

        $this->quote(['shipping_address_id' => $this->address('24')->uuid, 'shipping_method' => 'standard'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Some items in your cart are no longer available in the quantity chosen. Review your cart.');
    }

    public function test_public_shipping_methods_list(): void
    {
        ShippingMethod::query()->create(['name' => 'Hidden', 'code' => 'hidden', 'rate' => '10.00', 'is_active' => false]);

        $this->getJson('/api/v1/shipping-methods')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'standard')
            ->assertJsonPath('data.0.free_over_amount', '1000.00');
    }
}
