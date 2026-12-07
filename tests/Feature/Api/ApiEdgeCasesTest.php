<?php

namespace Tests\Feature\Api;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Services\CartService;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Gateways\FakeGateway;
use App\Modules\Payment\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;

/**
 * Phase 4 review fixes: error envelopes, edge cases found while documenting the API.
 */
class ApiEdgeCasesTest extends TestCase
{
    use PlacesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStore();
        Notification::fake();
    }

    public function test_another_shoppers_address_answers_the_404_envelope(): void
    {
        $address = ShopperAddress::factory()->for(ShopperAccount::factory()->create(), 'shopper')->create();

        $this->actingAsShopperToken($this->shopper)
            ->deleteJson("/api/v1/addresses/{$address->uuid}")
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Resource not found.', 'errors' => null]);
    }

    public function test_rule_errors_are_json_even_without_an_accept_header(): void
    {
        $variant = $this->variant;
        app(\App\Modules\Inventory\Services\StockService::class)->adjust($variant, -10, \App\Modules\Inventory\Enums\AdjustmentReason::Damaged);

        $this->post('/api/v1/cart/items', ['variant_id' => $variant->uuid, 'quantity' => 1])
            ->assertUnprocessable()
            ->assertExactJson(['success' => false, 'message' => 'This item is out of stock.', 'errors' => null]);
    }

    public function test_the_cart_shows_no_mrp_when_the_variant_has_none(): void
    {
        $this->variant->update(['mrp' => null]);
        [$cart] = app(CartService::class)->findOrCreate($this->shopper, null);
        app(CartService::class)->add($cart, $this->variant, 1);

        $this->actingAsShopperToken($this->shopper)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.mrp', null);
    }

    public function test_coupon_codes_are_stored_upper_case(): void
    {
        $this->assertSame('TENOFF', Coupon::factory()->create(['code' => ' tenOff '])->code);

        $this->placeOrder('cod', ['coupon_code' => 'tenoff']);
        $this->assertSame('TENOFF', Order::query()->sole()->coupon_code);
    }

    public function test_the_fake_gateway_webhook_does_not_exist_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->postJson('/api/v1/payments/webhook/fake', [])->assertNotFound();
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_verify_explains_a_payment_received_after_the_order_closed(): void
    {
        $order = $this->placeOrder('online');
        $gatewayOrderId = $this->actingAsShopperToken($this->shopper)
            ->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])->json('data.gateway_order_id');
        $this->travel(31)->minutes();
        app(PaymentService::class)->expireOverdue();

        $paid = FakeGateway::simulatePayment($gatewayOrderId);

        $this->actingAsShopperToken($this->shopper)->postJson('/api/v1/payments/verify', [
            'order_id' => $order->uuid,
            'gateway_order_id' => $gatewayOrderId,
            'gateway_payment_id' => $paid['payment_id'],
            'signature' => $paid['signature'],
        ])->assertOk()
            ->assertJsonPath('message', 'We received this payment after the order was closed or already paid. It is being refunded automatically.')
            ->assertJsonPath('data.status', 'payment_failed')
            ->assertJsonPath('data.payment_status', 'refunded');
    }
}
