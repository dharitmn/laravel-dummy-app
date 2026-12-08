<?php

namespace Tests\Feature\Storefront;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Gateways\FakeGateway;
use App\Modules\Payment\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;

/**
 * Phase 6.5: storefront checkout, order confirmation and online payment (decision D10).
 * Same PricingService, OrderPlacementService and PaymentService as the customer API.
 */
class CheckoutPagesTest extends TestCase
{
    use PlacesOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpStore();
    }

    private function fillCart(int $quantity = 2): void
    {
        [$cart] = app(CartService::class)->findOrCreate($this->shopper, null);
        app(CartService::class)->add($cart, $this->variant, $quantity);
    }

    private function apiGrandTotal(array $extra = []): string
    {
        return $this->actingAsShopperToken($this->shopper)->postJson('/api/v1/checkout/quote', [
            'shipping_address_id' => $this->address->uuid,
            'shipping_method' => 'standard',
            ...$extra,
        ])->assertOk()->json('data.grand_total');
    }

    private function orderForm(array $overrides = []): array
    {
        return [
            'idempotency_key' => 'web-'.uniqid(),
            'shipping_address_id' => $this->address->uuid,
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            ...$overrides,
        ];
    }

    public function test_guests_are_sent_to_sign_in_and_an_empty_cart_goes_back_to_the_cart(): void
    {
        $this->get('/checkout')->assertRedirect('/login');

        $this->actingAs($this->shopper, 'customer')->get('/checkout')
            ->assertRedirect('/cart')
            ->assertSessionHas('error', 'Your cart is empty.');
    }

    public function test_the_page_shows_the_same_server_side_quote_as_the_api(): void
    {
        $this->fillCart();
        $total = number_format((float) $this->apiGrandTotal(), 2);

        $this->actingAs($this->shopper, 'customer')->get('/checkout')->assertOk()
            ->assertSee($this->address->recipient_name)
            ->assertSee('Standard')
            ->assertSee('CGST')
            ->assertSee('Place order · ₹'.$total)
            ->assertSee('name="shipping_address_id" value="'.$this->address->uuid.'"', false)
            ->assertSee('name="payment_method" value="cod"', false)
            ->assertSee('name="robots" content="noindex"', false);
    }

    public function test_a_cart_with_problems_is_sent_back_to_the_cart(): void
    {
        $this->fillCart();
        $this->variant->update(['is_active' => false]);

        $this->actingAs($this->shopper, 'customer')->get('/checkout')
            ->assertRedirect('/cart')
            ->assertSessionHas('error');
    }

    public function test_a_shopper_without_an_address_adds_one_at_checkout(): void
    {
        $shopper = ShopperAccount::factory()->create();
        [$cart] = app(CartService::class)->findOrCreate($shopper, null);
        app(CartService::class)->add($cart, $this->variant, 1);

        $this->actingAs($shopper, 'customer')->get('/checkout')->assertOk()
            ->assertSee('Add a delivery address to see your total.')
            ->assertSee('<details class="mt-3 rounded-lg border border-gray-200 p-4"  open >', false);

        $this->from('/checkout')->post('/checkout/addresses', ['recipient_name' => 'Asha'])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['phone', 'line1', 'city', 'state_code', 'postal_code']);

        $response = $this->post('/checkout/addresses', [
            'recipient_name' => 'Asha Patel', 'phone' => '+91 98765 43210', 'line1' => '12 MG Road',
            'city' => 'Pune', 'state_code' => '27', 'postal_code' => '411001',
        ]);

        $address = ShopperAddress::query()->where('shopper_account_id', $shopper->id)->sole();
        $response->assertRedirect(route('shop.checkout', ['address' => $address->uuid]));
        $this->assertSame('9876543210', $address->phone);
        $this->assertTrue($address->is_default_shipping);

        // Maharashtra from Gujarat: IGST.
        $this->get(route('shop.checkout', ['address' => $address->uuid]))->assertOk()->assertSee('IGST')->assertDontSee('CGST');
    }

    public function test_cash_on_delivery_places_the_order_once_per_idempotency_key(): void
    {
        $this->fillCart();
        $total = $this->apiGrandTotal();
        $form = $this->orderForm(['grand_total' => '1.00', 'unit_price' => '0.01']);

        $response = $this->actingAs($this->shopper, 'customer')->post('/checkout', $form);
        $order = Order::query()->sole();
        $response->assertRedirect(route('shop.checkout.complete', $order->uuid))->assertSessionHas('success', 'Order placed.');

        // Totals come from the server, never from the form.
        $this->assertSame($total, number_format((float) $order->grand_total, 2, '.', ''));
        $this->assertTrue($order->isCashOnDelivery());
        $this->assertSame(0, CartItem::query()->count());

        // A double submit returns the first order.
        $this->post('/checkout', $form)->assertRedirect(route('shop.checkout.complete', $order->uuid));
        $this->assertSame(1, Order::query()->count());

        $this->get(route('shop.checkout.complete', $order->uuid))->assertOk()
            ->assertSee('Thank you! Order '.$order->number.' is placed.')
            ->assertSee('Cash on delivery');
    }

    public function test_online_payment_is_verified_with_the_gateway(): void
    {
        $this->fillCart();

        $this->actingAs($this->shopper, 'customer')->post('/checkout', $this->orderForm(['payment_method' => 'online']));
        $order = Order::query()->sole();
        $this->assertFalse($order->isCashOnDelivery());

        $this->get(route('shop.checkout.complete', $order->uuid))->assertOk()
            ->assertSee('is waiting for payment')
            ->assertSee('href="'.route('shop.checkout.pay', $order->uuid).'"', false);

        $this->get(route('shop.checkout.pay', $order->uuid))->assertOk()
            ->assertSee('Pay for order '.$order->number)
            ->assertSee('test mode');
        $payment = Payment::query()->where('order_id', $order->id)->sole();

        // A forged signature is refused.
        $this->from(route('shop.checkout.pay', $order->uuid))->post(route('shop.checkout.verify', $order->uuid), [
            'razorpay_order_id' => $payment->gateway_order_id,
            'razorpay_payment_id' => 'pay_forged',
            'razorpay_signature' => 'nope',
        ])->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->payment_status->value);

        $paid = FakeGateway::simulatePayment($payment->gateway_order_id);
        $this->post(route('shop.checkout.verify', $order->uuid), [
            'razorpay_order_id' => $payment->gateway_order_id,
            'razorpay_payment_id' => $paid['payment_id'],
            'razorpay_signature' => $paid['signature'],
        ])->assertRedirect(route('shop.checkout.complete', $order->uuid))
            ->assertSessionHas('success', 'Payment received. Your order is confirmed.');

        $this->assertSame('paid', $order->fresh()->payment_status->value);
        $this->assertSame('confirmed', $order->fresh()->status->value);

        // Paid: the pay page sends the shopper to the order.
        $this->get(route('shop.checkout.pay', $order->uuid))
            ->assertRedirect(route('shop.checkout.complete', $order->uuid))
            ->assertSessionHas('error', 'This order is already paid.');
    }

    public function test_a_coupon_is_applied_and_a_bad_one_is_reported(): void
    {
        Coupon::factory()->create(['code' => 'TENOFF', 'type' => 'percent', 'value' => '10.00']);
        $this->fillCart();
        $this->actingAs($this->shopper, 'customer');

        $this->get('/checkout?coupon=nope')->assertOk()
            ->assertSee('This coupon code is not valid.')
            ->assertDontSee('name="coupon_code"', false)
            ->assertSee('Place order · ₹'.number_format((float) $this->apiGrandTotal(), 2));

        $discounted = $this->apiGrandTotal(['coupon_code' => 'TENOFF']);
        $this->actingAs($this->shopper, 'customer')->get('/checkout?coupon=tenoff')->assertOk()
            ->assertSee('Coupon TENOFF applied.')
            ->assertSee('name="coupon_code" value="tenoff"', false)
            ->assertSee('Place order · ₹'.number_format((float) $discounted, 2));

        $this->post('/checkout', $this->orderForm(['coupon_code' => 'tenoff']));
        $order = Order::query()->sole();
        $this->assertSame('TENOFF', $order->coupon_code);
        $this->assertSame($discounted, number_format((float) $order->grand_total, 2, '.', ''));
    }

    public function test_another_shoppers_address_and_orders_are_refused(): void
    {
        $this->fillCart();
        $other = ShopperAccount::factory()->create();
        $theirs = ShopperAddress::factory()->for($other, 'shopper')->inState('24')->create();

        $this->actingAs($this->shopper, 'customer')->from('/checkout')
            ->post('/checkout', $this->orderForm(['shipping_address_id' => $theirs->uuid]))
            ->assertSessionHasErrors('shipping_address_id');
        $this->assertSame(0, Order::query()->count());

        $this->post('/checkout', $this->orderForm(['payment_method' => 'online']));
        $order = Order::query()->sole();

        $this->actingAs($other, 'customer');
        $this->get(route('shop.checkout.complete', $order->uuid))->assertNotFound();
        $this->get(route('shop.checkout.pay', $order->uuid))->assertNotFound();
        $this->post(route('shop.checkout.verify', $order->uuid), [
            'razorpay_order_id' => 'x', 'razorpay_payment_id' => 'y', 'razorpay_signature' => 'z',
        ])->assertNotFound();
    }

    public function test_a_missing_idempotency_key_is_refused(): void
    {
        $this->fillCart();

        $this->actingAs($this->shopper, 'customer')->from('/checkout')
            ->post('/checkout', $this->orderForm(['idempotency_key' => '']))
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors('idempotency_key');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_pay_page_opens_razorpay_checkout_with_the_server_intent(): void
    {
        $this->fillCart();
        $this->actingAs($this->shopper, 'customer')->post('/checkout', $this->orderForm(['payment_method' => 'online']));
        $order = Order::query()->sole();

        $html = view('shop.checkout.pay', ['order' => $order, 'intent' => [
            'gateway' => 'razorpay', 'key_id' => 'rzp_test_public', 'gateway_order_id' => 'order_ABC123',
            'amount' => 118000, 'currency' => 'INR', 'order_number' => $order->number, 'pay_by' => null,
            'prefill' => ['name' => 'Asha', 'email' => 'asha@example.com', 'contact' => null],
        ]])->render();

        $this->assertStringContainsString('https://checkout.razorpay.com/v1/checkout.js', $html);
        $this->assertStringContainsString('rzp_test_public', $html);
        $this->assertStringContainsString('order_ABC123', $html);
        $this->assertStringContainsString('action="'.route('shop.checkout.verify', $order->uuid).'"', $html);
        $this->assertStringContainsString('₹1,180.00', $html);
    }
}
