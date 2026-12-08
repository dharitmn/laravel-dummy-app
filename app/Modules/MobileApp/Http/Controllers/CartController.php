<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Controllers;

use App\Modules\MobileApp\Support\ApiResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cart, wishlist and review screens. The server owns the cart (prices, stock checks,
 * limits); a guest's cart is named by the guest cart token kept in the TokenStore and is
 * merged into the shopper's cart when they sign in.
 */
class CartController extends Controller
{
    public function show(): View
    {
        $read = $this->read('cart', personal: true);

        return view('app.cart.show', ['cart' => $read['result']->array(), 'offline' => $read['offline']]);
    }

    public function add(Request $request): RedirectResponse
    {
        $result = $this->api->post('cart/items', [
            'variant_id' => (string) $request->input('variant_id'),
            'quantity' => (int) $request->input('quantity', 1),
        ]);

        return $this->changed($result, $request->boolean('buy_now') ? 'app.cart' : null);
    }

    public function update(Request $request, string $variant): RedirectResponse
    {
        return $this->changed($this->api->put("cart/items/{$variant}", ['quantity' => (int) $request->input('quantity')]));
    }

    public function remove(string $variant): RedirectResponse
    {
        return $this->changed($this->api->delete("cart/items/{$variant}"));
    }

    public function wishlist(): View
    {
        $read = $this->read('wishlist', personal: true);

        return view('app.cart.wishlist', ['items' => $read['result']->array(), 'offline' => $read['offline']]);
    }

    public function save(Request $request): RedirectResponse
    {
        $result = $this->api->post('wishlist', array_filter([
            'product_id' => (string) $request->input('product_id'),
            'variant_id' => $request->input('variant_id') ?: null,
        ]));

        $this->cache->forget('wishlist', personal: true);

        return $result->ok() ? back()->with('success', $result->message) : $this->refused($result);
    }

    public function unsave(string $item): RedirectResponse
    {
        $result = $this->api->delete("wishlist/{$item}");
        $this->cache->forget('wishlist', personal: true);

        return $result->ok() ? back()->with('success', $result->message) : $this->refused($result);
    }

    public function review(Request $request, string $slug): RedirectResponse
    {
        $result = $this->api->post("products/{$slug}/reviews", [
            'rating' => (int) $request->input('rating'),
            'title' => $request->input('title') ?: null,
            'body' => $request->input('body') ?: null,
        ]);

        return $result->ok() ? back()->with('success', $result->message) : $this->refused($result);
    }

    private function changed(ApiResult $result, ?string $redirectTo = null): RedirectResponse
    {
        $this->cache->forget('cart', personal: true);

        if (! $result->ok()) {
            return $this->refused($result);
        }

        return ($redirectTo ? redirect()->route($redirectTo) : back())->with('success', $result->message);
    }
}
