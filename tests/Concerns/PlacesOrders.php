<?php

namespace Tests\Concerns;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Gateways\FakeGateway;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Shipping\Models\ShippingMethod;

/**
 * A store with one product (₹590, 18% GST, 10 in stock), a shopper with a Gujarat address
 * and a ₹50 shipping method. placeOrder() buys two: ₹1,230.00 in total.
 */
trait PlacesOrders
{
    protected ShopperAccount $shopper;

    protected ShopperAddress $address;

    protected ProductVariant $variant;

    protected function setUpStore(): void
    {
        $this->seed(\Database\Seeders\SettingsSeeder::class);
        app(SettingsService::class)->update(['store.state_code' => '24']);
        config(['shop.payment_gateway' => 'fake', 'shop.payment_window_minutes' => 30]);

        $this->shopper = ShopperAccount::factory()->create();
        $this->address = ShopperAddress::factory()->for($this->shopper, 'shopper')->inState('24')->create();
        ShippingMethod::query()->create(['name' => 'Standard', 'code' => 'standard', 'rate' => '50.00']);

        $hsn = HsnCode::factory()->create(['gst_rate' => '18.00']);
        $this->variant = Product::factory()->published()->withVariant(['price' => '590.00'])
            ->create(['hsn_code_id' => $hsn->id])->variants()->sole();
        app(StockService::class)->adjust($this->variant, 10, AdjustmentReason::Received);
    }

    protected function placeOrder(string $paymentMethod = 'cod', array $extra = []): Order
    {
        [$cart] = app(CartService::class)->findOrCreate($this->shopper, null);
        app(CartService::class)->add($cart, $this->variant, 2);

        $id = $this->actingAsShopperToken($this->shopper)
            ->withHeaders(['Idempotency-Key' => 'order-test-'.uniqid()])
            ->postJson('/api/v1/checkout', array_merge([
                'shipping_address_id' => $this->address->uuid,
                'shipping_method' => 'standard',
                'payment_method' => $paymentMethod,
            ], $extra))
            ->assertCreated()
            ->json('data.id');

        return Order::query()->where('uuid', $id)->sole();
    }

    /** Places an online order and pays it through the fake gateway. */
    protected function placePaidOrder(): Order
    {
        $order = $this->placeOrder('online');
        $gatewayOrderId = $this->actingAsShopperToken($this->shopper)
            ->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])
            ->assertOk()
            ->json('data.gateway_order_id');
        $paid = FakeGateway::simulatePayment($gatewayOrderId);

        $this->actingAsShopperToken($this->shopper)->postJson('/api/v1/payments/verify', [
            'order_id' => $order->uuid,
            'gateway_order_id' => $gatewayOrderId,
            'gateway_payment_id' => $paid['payment_id'],
            'signature' => $paid['signature'],
        ])->assertOk()->assertJsonPath('data.status', 'confirmed');

        return $order->fresh();
    }

    /** [on_hand, reserved] of the store's product. */
    protected function stock(): array
    {
        $inventory = app(StockService::class)->find($this->variant);

        return [$inventory->on_hand, $inventory->reserved];
    }
}
