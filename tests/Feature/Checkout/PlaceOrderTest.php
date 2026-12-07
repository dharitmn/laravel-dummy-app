<?php

namespace Tests\Feature\Checkout;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Marketing\Models\CouponUsage;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Notifications\OrderPlacedNotification;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 4 task 4.5: order placement with stock locking and an idempotency key.
 */
class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private ShopperAccount $shopper;

    private ShopperAddress $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\SettingsSeeder::class);
        app(SettingsService::class)->update(['store.state_code' => '24']);
        config(['shop.payment_gateway' => 'fake', 'shop.payment_window_minutes' => 30, 'shop.order_number_prefix' => 'ORD']);
        Notification::fake();

        $this->shopper = ShopperAccount::factory()->create();
        $this->address = ShopperAddress::factory()->for($this->shopper, 'shopper')->inState('24')->create();
        ShippingMethod::query()->create(['name' => 'Standard', 'code' => 'standard', 'rate' => '50.00']);
    }

    private function inCart(string $price = '590.00', int $stock = 10, int $quantity = 2): ProductVariant
    {
        $hsn = HsnCode::factory()->create(['gst_rate' => '18.00']);
        $variant = Product::factory()->published()->withVariant(['price' => $price])->create(['hsn_code_id' => $hsn->id])->variants()->sole();
        app(StockService::class)->adjust($variant, $stock, AdjustmentReason::Received);
        [$cart] = app(CartService::class)->findOrCreate($this->shopper, null);
        app(CartService::class)->add($cart, $variant, $quantity);

        return $variant;
    }

    private function checkout(array $overrides = [], string $key = 'key-0001-abcd')
    {
        return $this->actingAsShopperToken($this->shopper)
            ->withHeaders(['Idempotency-Key' => $key])
            ->postJson('/api/v1/checkout', array_merge([
                'shipping_address_id' => $this->address->uuid,
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
            ], $overrides));
    }

    public function test_a_cash_on_delivery_order_sells_the_stock_and_empties_the_cart(): void
    {
        $variant = $this->inCart('590.00', stock: 10, quantity: 2);

        $response = $this->checkout()
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.payment_method', 'cod')
            ->assertJsonPath('data.grand_total', '1230.00') // 1180 + 50 shipping
            ->assertJsonPath('data.cgst_total', '90.00')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.addresses.shipping.state_name', 'Gujarat')
            ->assertJsonPath('data.timeline.0.status', 'confirmed');

        $this->assertMatchesRegularExpression('/^ORD-\d{6}-[A-Z2-9]{6}$/', $response->json('data.number'));

        $order = Order::query()->sole();
        $this->assertSame(8, app(StockService::class)->find($variant)->on_hand);
        $sale = StockMovement::query()->where('type', StockMovementType::Sale)->sole();
        $this->assertSame(-2, $sale->quantity);
        $this->assertTrue($sale->reference->is($order));
        $this->assertSame(0, CartItem::query()->count());

        Notification::assertSentTo($this->shopper, OrderPlacedNotification::class);
    }

    public function test_an_online_order_reserves_stock_until_payment(): void
    {
        $variant = $this->inCart(stock: 10, quantity: 3);

        $this->checkout(['payment_method' => 'online'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.payment_method', 'online');

        $inventory = app(StockService::class)->find($variant);
        $this->assertSame([10, 3], [$inventory->on_hand, $inventory->reserved]);
        $order = Order::query()->sole();
        $this->assertSame('fake', $order->payment_method);
        $this->assertTrue($order->reservation_expires_at->between(now()->addMinutes(29), now()->addMinutes(31)));
        Notification::assertNothingSent();
    }

    public function test_the_same_idempotency_key_returns_the_first_order(): void
    {
        $this->inCart();

        $first = $this->checkout()->assertCreated()->json('data.id');

        // The cart is empty now, but the repeat still answers with the first order.
        $this->checkout()->assertOk()->assertJsonPath('data.id', $first)->assertJsonPath('message', 'Order already placed.');
        $this->assertSame(1, Order::query()->count());

        $this->checkout(['payment_method' => 'online'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This Idempotency-Key was already used for a different checkout. Send a new key.');
    }

    public function test_an_idempotency_key_is_required(): void
    {
        $this->inCart();

        $this->checkout(key: '')->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->checkout(key: 'short')->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_keys_are_per_shopper(): void
    {
        $this->inCart();
        $this->checkout()->assertCreated();

        $other = ShopperAccount::factory()->create();
        $address = ShopperAddress::factory()->for($other, 'shopper')->inState('24')->create();
        $variant = Product::factory()->published()->withVariant()->create()->variants()->sole();
        app(StockService::class)->adjust($variant, 5, AdjustmentReason::Received);
        [$cart] = app(CartService::class)->findOrCreate($other, null);
        app(CartService::class)->add($cart, $variant, 1);

        $this->actingAsShopperToken($other)->withHeaders(['Idempotency-Key' => 'key-0001-abcd'])
            ->postJson('/api/v1/checkout', ['shipping_address_id' => $address->uuid, 'shipping_method' => 'standard', 'payment_method' => 'cod'])
            ->assertCreated();

        $this->assertSame(2, Order::query()->count());
    }

    public function test_stock_is_checked_again_under_lock_and_nothing_is_saved_on_failure(): void
    {
        $variant = $this->inCart(stock: 2, quantity: 2);
        Coupon::factory()->create(['code' => 'TEN']);
        // Someone else buys one after it went into the cart.
        app(StockService::class)->adjust($variant, -1, AdjustmentReason::Damaged);

        $this->checkout(['coupon_code' => 'TEN'])->assertUnprocessable();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, CouponUsage::query()->count());
        $this->assertSame(1, CartItem::query()->count());
    }

    public function test_a_coupon_is_recorded_and_its_limit_enforced(): void
    {
        Coupon::factory()->create(['code' => 'ONCE', 'per_customer_limit' => 1]);
        $this->inCart();

        $this->checkout(['coupon_code' => 'once'])->assertCreated()->assertJsonPath('data.coupon_code', 'ONCE');
        $this->assertSame(1, CouponUsage::query()->count());

        $this->inCart();
        $this->checkout(['coupon_code' => 'ONCE'], 'key-0002-abcd')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You have already used this coupon.');
    }

    public function test_the_order_is_a_snapshot(): void
    {
        $variant = $this->inCart('590.00');
        $this->checkout()->assertCreated();

        $variant->update(['price' => '999.00']);
        $variant->product->update(['name' => 'Renamed']);
        $this->address->update(['city' => 'Elsewhere']);

        $order = Order::query()->sole();
        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/orders/{$order->uuid}")
            ->assertOk()
            ->assertJsonPath('data.items.0.unit_price', '590.00')
            ->assertJsonPath('data.items.0.product_name', $order->items->first()->product_name)
            ->assertJsonPath('data.addresses.shipping.city', $order->addresses->firstWhere('type', 'shipping')->city);
        $this->assertNotSame('Renamed', $order->items->first()->product_name);
    }

    public function test_online_payment_needs_at_least_one_rupee(): void
    {
        Coupon::factory()->fixed('10000.00')->create(['code' => 'FREE']);
        ShippingMethod::query()->where('code', 'standard')->update(['rate' => '0.00']);
        $this->inCart();

        $this->checkout(['payment_method' => 'online', 'coupon_code' => 'FREE'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Online payment needs an order total of at least ₹1.00.');
    }

    public function test_shoppers_see_only_their_own_orders(): void
    {
        $this->inCart();
        $id = $this->checkout()->json('data.id');

        $this->actingAsShopperToken($this->shopper)->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $id);

        $intruder = $this->actingAsShopperToken(ShopperAccount::factory()->create());
        $intruder->getJson('/api/v1/orders')->assertJsonPath('meta.total', 0);
        $intruder->getJson("/api/v1/orders/{$id}")->assertNotFound();
    }
}
