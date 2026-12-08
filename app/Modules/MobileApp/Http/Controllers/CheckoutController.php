<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Controllers;

use App\Modules\MobileApp\Exceptions\ShopUnreachable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Checkout, payment and order confirmation. Totals, GST, shipping, coupons and cash on
 * delivery rules all come from the server's quote; the order is placed with an
 * Idempotency-Key made when the page was shown, so a double tap places one order. The
 * Razorpay result is verified by the server (POST /payments/verify), never in the app.
 */
class CheckoutController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $cart = $this->api->get('cart')->array();

        if (($cart['items'] ?? []) === []) {
            return redirect()->route('app.cart')->with('error', 'Your cart is empty.');
        }

        $addresses = $this->api->get('addresses')->array();

        if ($addresses === []) {
            $request->session()->put('app.after_address', route('app.checkout'));

            return redirect()->route('app.addresses.create')->with('success', 'Add a delivery address to check out.');
        }

        $methods = $this->api->get('shipping-methods')->array();
        $choice = $this->choice($request, $addresses, $methods);
        $quote = $this->api->post('checkout/quote', $choice);

        return view('app.checkout.show', [
            'cart' => $cart,
            'addresses' => $addresses,
            'methods' => $methods,
            'choice' => $choice,
            'quote' => $quote->ok() ? $quote->array() : null,
            'problem' => $quote->ok() ? null : $quote->errorMessage(),
            'problemFields' => $quote->errors,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function place(Request $request): RedirectResponse
    {
        $key = (string) $request->input('idempotency_key');
        $body = array_filter([
            'shipping_address_id' => (string) $request->input('shipping_address_id'),
            'billing_address_id' => $request->input('billing_address_id') ?: null,
            'shipping_method' => (string) $request->input('shipping_method'),
            'coupon_code' => $request->input('coupon_code') ?: null,
            'payment_method' => (string) $request->input('payment_method'),
        ], fn ($value) => $value !== null);

        $result = $this->api->post('checkout', $body, ['Idempotency-Key' => $key]);
        $this->cache->forget('cart', personal: true);
        $this->cache->forget('orders', personal: true);

        if (! $result->ok()) {
            return redirect()->route('app.checkout', $request->only(['shipping_address_id', 'shipping_method', 'payment_method', 'coupon_code']))
                ->withErrors($result->errors)
                ->with('error', $result->invalid() ? 'Check your order details.' : $result->errorMessage());
        }

        $order = $result->array();

        return $order['status'] === 'pending_payment'
            ? redirect()->route('app.checkout.pay', $order['id'])
            : redirect()->route('app.checkout.complete', $order['id'])->with('success', $result->message);
    }

    public function pay(string $order): View|RedirectResponse
    {
        $result = $this->api->post('payments/intent', ['order_id' => $order]);

        if (! $result->ok()) {
            abort_if($result->notFound(), 404);

            return redirect()->route('app.orders.show', $order)->with('error', $result->errorMessage());
        }

        return view('app.checkout.pay', ['intent' => $result->array()]);
    }

    public function verify(Request $request, string $order): RedirectResponse
    {
        $result = $this->api->post('payments/verify', [
            'order_id' => $order,
            'gateway_order_id' => (string) $request->input('razorpay_order_id'),
            'gateway_payment_id' => (string) $request->input('razorpay_payment_id'),
            'signature' => (string) $request->input('razorpay_signature'),
        ]);
        $this->cache->forget('orders', personal: true);

        if (! $result->ok()) {
            return redirect()->route('app.orders.show', $order)->with('error', $result->errorMessage());
        }

        $paid = ($result->array()['payment_status'] ?? null) === 'paid';

        return redirect()->route('app.checkout.complete', $order)->with($paid ? 'success' : 'error', $result->message);
    }

    public function complete(string $order): View
    {
        $read = $this->read("orders/{$order}", personal: true);

        return view('app.checkout.complete', ['order' => $read['result']->array()]);
    }

    /**
     * The shopper's choices, defaulting to their default address, the first delivery
     * method and online payment. The server checks every one of them.
     *
     * @param  array<int, array<string, mixed>>  $addresses
     * @param  array<int, array<string, mixed>>  $methods
     * @return array<string, string>
     */
    private function choice(Request $request, array $addresses, array $methods): array
    {
        $addressIds = array_column($addresses, 'id');
        $default = collect($addresses)->firstWhere('is_default_shipping', true)['id'] ?? $addressIds[0];
        $address = in_array($request->query('shipping_address_id'), $addressIds, true) ? $request->query('shipping_address_id') : $default;

        $codes = array_column($methods, 'code');
        $method = in_array($request->query('shipping_method'), $codes, true) ? $request->query('shipping_method') : ($codes[0] ?? '');

        return array_filter([
            'shipping_address_id' => (string) $address,
            'shipping_method' => (string) $method,
            'payment_method' => $request->query('payment_method') === 'cod' ? 'cod' : 'online',
            'coupon_code' => trim((string) $request->query('coupon_code')) ?: null,
        ], fn ($value) => $value !== null);
    }
}
