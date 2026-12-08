<?php

namespace Tests\Feature\MobileApp;

use App\Modules\Order\Models\Order;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRolesAndPermissions;

/**
 * Phase 7.3: the customer app screens (decision D13) show what the shopper API answers
 * and send the shopper's choices back. Prices, totals, stock and payment results always
 * come from the server.
 */
class CustomerAppTest extends CustomerAppTestCase
{
    use SeedsRolesAndPermissions;

    private function slug(): string
    {
        return $this->variant->product->slug;
    }

    /** Real answers of the public catalog endpoints. */
    private function catalog(): array
    {
        $slug = $this->slug();

        return [
            'GET home' => $this->fromServer('GET', 'home'),
            'GET categories' => $this->fromServer('GET', 'categories'),
            'GET products' => $this->fromServer('GET', 'products'),
            "GET products/{$slug}" => $this->fromServer('GET', "products/{$slug}"),
            "GET products/{$slug}/reviews" => $this->fromServer('GET', "products/{$slug}/reviews"),
            "GET products/{$slug}/reviews/mine" => $this->fromServer('GET', "products/{$slug}/reviews/mine", asShopper: true),
        ];
    }

    public function test_the_first_launch_shows_onboarding_then_the_home_screen(): void
    {
        $this->fakeShop($this->catalog());

        $this->get('/app')->assertRedirect(route('app.welcome'));
        $this->get('/app/welcome')->assertOk()->assertSee('Start shopping');
        $this->post('/app/welcome')->assertRedirect(route('app.home'));
        $this->assertTrue($this->tokens()->onboarded());

        $this->get('/app')->assertOk()->assertSee($this->variant->product->name);
    }

    public function test_catalog_screens_show_the_server_catalog_and_pass_filters_through(): void
    {
        $this->onboarded()->fakeShop($this->catalog());
        $product = $this->variant->product;

        $this->get('/app/categories')->assertOk();
        $this->get('/app/products?q=bottle&sort=price_asc&ignored=1')->assertOk()->assertSee($product->name);

        $query = [];
        parse_str((string) parse_url($this->sent('GET', 'products')->url(), PHP_URL_QUERY), $query);
        $this->assertSame(['q' => 'bottle', 'sort' => 'price_asc', 'per_page' => '20'], $query);

        $this->get("/app/products/{$this->slug()}")
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Add to cart')
            ->assertDontSee('Save to wishlist');

        $this->get('/app/products/no-such-product')->assertNotFound();
    }

    public function test_signing_in_keeps_the_token_encrypted_on_the_phone_only(): void
    {
        $login = $this->fromServer('POST', 'login', ['email' => $this->shopper->email, 'password' => 'password', 'device_name' => 'test']);
        $token = $login['data']['token'];
        $this->tokens()->putCartToken('guest-cart-1');
        $this->onboarded()->fakeShop(['POST login' => $login]);

        $this->post('/app/login', ['email' => $this->shopper->email, 'password' => 'password'])
            ->assertRedirect(route('app.home'))
            ->assertSessionHas('success');

        $sent = $this->sent('POST', 'login');
        $this->assertSame($this->shopper->email, $sent['email']);
        $this->assertSame('Customer app (preview)', $sent['device_name']);
        // The guest cart is sent along so the server joins it to the account, then forgotten.
        $this->assertSame('guest-cart-1', $sent->header('X-Cart-Token')[0]);
        $this->assertNull($this->tokens()->cartToken());

        $this->assertSame($token, $this->tokens()->shopperToken());
        $this->assertSame($this->shopper->uuid, $this->tokens()->account()['uuid']);
        $this->assertStringNotContainsString($token, (string) file_get_contents($this->credentials));
        $this->assertStringNotContainsString($token, serialize(session()->all()));

        // The token goes to the server as a bearer token on later calls.
        $this->fakeShop(['GET wishlist' => $this->fromServer('GET', 'wishlist', asShopper: true)]);
        $this->get('/app/wishlist')->assertOk();
        $this->assertSame('Bearer '.$token, $this->sent('GET', 'wishlist')->header('Authorization')[0]);
    }

    public function test_a_refused_sign_in_shows_the_server_errors(): void
    {
        $refused = $this->fromServer('POST', 'login', ['email' => $this->shopper->email, 'password' => 'wrong-password', 'device_name' => 'test']);
        $this->onboarded()->fakeShop(['POST login' => fn () => Http::response($refused, 422)]);

        $this->from('/app/login')->post('/app/login', ['email' => $this->shopper->email, 'password' => 'wrong-password'])
            ->assertRedirect('/app/login')
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email');

        $this->assertFalse($this->tokens()->signedIn());
    }

    public function test_signed_in_screens_ask_for_sign_in_and_return_afterwards(): void
    {
        $login = $this->fromServer('POST', 'login', ['email' => $this->shopper->email, 'password' => 'password', 'device_name' => 'test']);
        $this->onboarded()->fakeShop(['POST login' => $login]);

        foreach (['/app/account', '/app/account/orders', '/app/wishlist', '/app/checkout'] as $screen) {
            $this->get($screen)->assertRedirect(route('app.login'));
        }

        $this->post('/app/login', ['email' => $this->shopper->email, 'password' => 'password'])
            ->assertRedirect(url('/app/checkout'));
    }

    public function test_a_token_the_server_refuses_signs_the_shopper_out(): void
    {
        $this->signedIn()->fakeShop(['GET cart' => fn () => Http::response(['success' => false, 'message' => 'Unauthenticated.'], 401)]);

        $this->get('/app/cart')->assertRedirect(route('app.login'))->assertSessionHas('error', 'Please sign in again.');

        $this->assertFalse($this->tokens()->signedIn());
    }

    public function test_a_credentials_file_that_cannot_be_decrypted_starts_signed_out(): void
    {
        // For example after a reinstall with a new key: no crash, just signed out.
        file_put_contents($this->credentials, 'not-encrypted');
        $this->fakeShop([]);

        $this->assertFalse($this->tokens()->signedIn());
        $this->get('/app/account')->assertRedirect(route('app.login'));
    }

    public function test_a_guest_cart_is_named_by_its_token_and_sent_back(): void
    {
        $added = $this->fromServer('POST', 'cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 2]);
        $cartToken = $added['data']['cart_token'];
        $cart = $this->fromServer('GET', 'cart', headers: ['X-Cart-Token' => $cartToken]);
        $this->onboarded()->fakeShop(['POST cart/items' => $added, 'GET cart' => $cart]);

        $this->from("/app/products/{$this->slug()}")
            ->post('/app/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 2, 'price' => '1.00'])
            ->assertRedirect("/app/products/{$this->slug()}");

        $this->assertSame(['variant_id' => $this->variant->uuid, 'quantity' => 2], $this->sent('POST', 'cart/items')->data());
        $this->assertSame($cartToken, $this->tokens()->cartToken());

        $this->get('/app/cart')->assertOk()->assertSee($this->variant->product->name)->assertSee('1,180.00');
        $this->assertSame($cartToken, $this->sent('GET', 'cart')->header('X-Cart-Token')[0]);
    }

    public function test_checkout_shows_the_server_quote_and_places_the_order_with_an_idempotency_key(): void
    {
        $this->placeOrder('cod');                                  // a real order to answer with
        $order = Order::query()->sole();
        $placed = $this->fromServer('GET', "orders/{$order->uuid}", asShopper: true);
        $placed['message'] = 'Order placed.';

        [$cart] = app(\App\Modules\Cart\Services\CartService::class)->findOrCreate($this->shopper, null);
        app(\App\Modules\Cart\Services\CartService::class)->add($cart, $this->variant, 2);
        $choice = ['shipping_address_id' => $this->address->uuid, 'shipping_method' => 'standard', 'payment_method' => 'cod'];

        $this->signedIn()->fakeShop([
            'GET cart' => $this->fromServer('GET', 'cart', asShopper: true),
            'GET addresses' => $this->fromServer('GET', 'addresses', asShopper: true),
            'GET shipping-methods' => $this->fromServer('GET', 'shipping-methods', asShopper: true),
            'POST checkout/quote' => $this->fromServer('POST', 'checkout/quote', $choice, asShopper: true),
            'POST checkout' => fn () => Http::response($placed, 201),
            "GET orders/{$order->uuid}" => $placed,
        ]);

        $this->get('/app/checkout?payment_method=cod')
            ->assertOk()
            ->assertSee('1,230.00')
            ->assertSee('Place order');
        $this->assertSame($choice, $this->sent('POST', 'checkout/quote')->data());

        $this->post('/app/checkout', $choice + ['idempotency_key' => 'app-key-1', 'grand_total' => '1.00', 'unit_price' => '1.00'])
            ->assertRedirect(route('app.checkout.complete', $order->uuid));

        $sent = $this->sent('POST', 'checkout');
        $this->assertSame('app-key-1', $sent->header('Idempotency-Key')[0]);
        $this->assertSame($choice, $sent->data(), 'Only the choices are sent, never prices or totals.');

        $this->get(route('app.checkout.complete', $order->uuid))->assertOk()->assertSee($order->number);
    }

    public function test_an_online_order_goes_to_payment_and_the_server_verifies_it(): void
    {
        $order = $this->placeOrder('online');
        $pending = $this->fromServer('GET', "orders/{$order->uuid}", asShopper: true);
        $intent = $this->fromServer('POST', 'payments/intent', ['order_id' => $order->uuid], asShopper: true);

        $this->signedIn()->fakeShop([
            'POST checkout' => fn () => Http::response($pending, 201),
            'POST payments/intent' => $intent,
            'POST payments/verify' => ['success' => true, 'message' => 'Payment received.', 'data' => ['status' => 'confirmed', 'payment_status' => 'paid']],
        ]);

        $this->post('/app/checkout', [
            'idempotency_key' => 'app-key-2', 'shipping_address_id' => $this->address->uuid, 'shipping_method' => 'standard', 'payment_method' => 'online',
        ])->assertRedirect(route('app.checkout.pay', $order->uuid));

        $this->get(route('app.checkout.pay', $order->uuid))->assertOk()->assertSee($order->number)->assertSee('1,230.00');
        $this->assertSame(['order_id' => $order->uuid], $this->sent('POST', 'payments/intent')->data());

        $this->post(route('app.checkout.verify', $order->uuid), [
            'razorpay_order_id' => 'order_X', 'razorpay_payment_id' => 'pay_X', 'razorpay_signature' => 'sig_X',
        ])->assertRedirect(route('app.checkout.complete', $order->uuid))->assertSessionHas('success', 'Payment received.');

        $this->assertSame([
            'order_id' => $order->uuid, 'gateway_order_id' => 'order_X', 'gateway_payment_id' => 'pay_X', 'signature' => 'sig_X',
        ], $this->sent('POST', 'payments/verify')->data());
    }

    public function test_screens_seen_before_are_shown_offline_and_others_explain_the_problem(): void
    {
        $this->onboarded()->fakeShop($this->catalog());
        $name = $this->variant->product->name;

        $this->get("/app/products/{$this->slug()}")->assertOk()->assertDontSee('You are offline');

        $this->shopOffline = true;

        $this->get("/app/products/{$this->slug()}")->assertOk()->assertSee($name)->assertSee('You are offline');
        $this->get('/app/categories')->assertStatus(503)->assertSee('cannot be reached');
        $this->from('/app/login')->post('/app/login', ['email' => 'a@example.com', 'password' => 'x'])
            ->assertRedirect('/app/login')
            ->assertSessionHas('error');
    }

    public function test_signing_out_forgets_the_token_and_the_saved_personal_screens(): void
    {
        $order = $this->placeOrder('cod');
        $this->signedIn()->fakeShop([
            'GET orders' => $this->fromServer('GET', 'orders', asShopper: true),
            'POST logout' => ['success' => true, 'message' => 'Signed out.', 'data' => null],
        ]);

        $this->get('/app/account/orders')->assertOk()->assertSee($order->number);

        $this->post('/app/logout')->assertRedirect(route('app.home'));
        $this->sent('POST', 'logout');
        $this->assertFalse($this->tokens()->signedIn());

        // Signed in again on a phone without a connection: the old copy is gone.
        $this->signedIn();
        $this->shopOffline = true;
        $this->get('/app/account/orders')->assertStatus(503);
    }

    public function test_the_order_screen_shows_tracking_and_cancels_through_the_server(): void
    {
        $order = $this->placeOrder('cod');
        $this->actingAsStaffToken($this->withRole('order-manager'));
        foreach (['processing', 'packed'] as $status) {
            $this->postJson("/api/v1/admin/orders/{$order->uuid}/status", ['status' => $status])->assertOk();
        }
        $this->postJson("/api/v1/admin/orders/{$order->uuid}/status", [
            'status' => 'shipped', 'carrier' => 'Delhivery', 'tracking_number' => 'DL123', 'tracking_url' => 'https://track.example.com/DL123',
        ])->assertOk();

        $shipped = $this->fromServer('GET', "orders/{$order->uuid}", asShopper: true);
        $this->assertSame('DL123', $shipped['data']['shipment']['tracking_number']);

        $this->signedIn()->fakeShop([
            "GET orders/{$order->uuid}" => $shipped,
            "POST orders/{$order->uuid}/cancel" => fn () => Http::response(['success' => false, 'message' => 'An order that is shipped cannot be cancelled.', 'data' => null], 422),
        ]);

        $this->get(route('app.orders.show', $order->uuid))
            ->assertOk()
            ->assertSee('Delhivery')
            ->assertSee('DL123')
            ->assertSee('https://track.example.com/DL123');

        $this->from(route('app.orders.show', $order->uuid))
            ->post(route('app.orders.cancel', $order->uuid), ['reason' => 'Changed my mind'])
            ->assertRedirect(route('app.orders.show', $order->uuid))
            ->assertSessionHas('error', 'An order that is shipped cannot be cancelled.');
        $this->assertSame(['reason' => 'Changed my mind'], $this->sent('POST', "orders/{$order->uuid}/cancel")->data());
    }

    public function test_a_shopper_without_an_address_adds_one_and_returns_to_checkout(): void
    {
        [$cart] = app(\App\Modules\Cart\Services\CartService::class)->findOrCreate($this->shopper, null);
        app(\App\Modules\Cart\Services\CartService::class)->add($cart, $this->variant, 1);
        $address = [
            'label' => 'Home', 'recipient_name' => 'Asha Patel', 'phone' => '9876543210', 'line1' => '12 Lake Road',
            'city' => 'Ahmedabad', 'state_code' => '24', 'postal_code' => '380001',
        ];

        $this->signedIn()->fakeShop([
            'GET cart' => $this->fromServer('GET', 'cart', asShopper: true),
            'GET addresses' => ['success' => true, 'data' => []],
            'POST addresses' => fn () => Http::response($this->fromServer('POST', 'addresses', $address, asShopper: true), 201),
        ]);

        $this->get('/app/checkout')->assertRedirect(route('app.addresses.create'));
        $this->get('/app/account/addresses/create')->assertOk();

        $this->post('/app/account/addresses', $address)->assertRedirect(route('app.checkout'));
        $this->assertSame('12 Lake Road', $this->sent('POST', 'addresses')['line1']);
    }

    public function test_inside_the_phone_every_address_opens_an_app_screen(): void
    {
        $this->onboarded()->fakeShop($this->catalog());
        config(['nativephp-internal.running' => true]);

        $this->get("/products/{$this->slug()}?utm=x")->assertRedirect("/app/products/{$this->slug()}?utm=x");
        $this->get('/cart')->assertRedirect('/app/cart');
        $this->get('/account/orders/abc')->assertRedirect('/app/account/orders/abc');
        $this->get('/admin/orders')->assertRedirect('/app');
        $this->get('/')->assertRedirect('/app');
        $this->get('/app')->assertOk();
        $this->post('/no-such-page')->assertNotFound();   // only GET requests are moved
    }

    public function test_on_the_server_web_addresses_are_left_alone(): void
    {
        $this->get("/products/{$this->slug()}")->assertOk()->assertSee($this->variant->product->name);
        $this->get('/')->assertOk();
    }
}
