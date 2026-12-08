<?php

declare(strict_types=1);

namespace App\Modules\Cart\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Exceptions\CartRuleViolation;
use App\Modules\Cart\Http\Requests\Api\CartItemRequest;
use App\Modules\Cart\Http\Resources\CartResource;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartService;
use App\Modules\Cart\Support\StorefrontCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The storefront website's cart page (decision D10). Same CartService and CartResource as
 * the customer API; the cart is the signed-in shopper's or a guest cart kept in the session.
 */
class CartController extends Controller
{
    public function __construct(protected CartService $carts, protected StorefrontCart $storefront)
    {
    }

    public function show(): View
    {
        $cart = $this->storefront->current();

        return view('shop.cart.show', [
            'cart' => CartResource::make($cart, $this->carts->lines($cart), $this->carts->currency()),
        ]);
    }

    public function store(CartItemRequest $request): RedirectResponse
    {
        $variant = $this->carts->variant($request->string('variant_id')->toString());
        $this->carts->add($this->storefront->forWriting(), $variant, $request->integer('quantity'));

        return redirect()->route('shop.cart')->with('success', 'Added to cart.');
    }

    public function update(CartItemRequest $request, string $variant): RedirectResponse
    {
        $this->carts->update($this->existingCart(), $this->carts->variant($variant), $request->integer('quantity'));

        return redirect()->route('shop.cart')->with('success', 'Cart updated.');
    }

    public function destroy(string $variant): RedirectResponse
    {
        $this->carts->remove($this->existingCart(), $this->carts->variant($variant));

        return redirect()->route('shop.cart')->with('success', 'Removed from cart.');
    }

    private function existingCart(): Cart
    {
        return $this->storefront->current() ?? throw new CartRuleViolation('Your cart is empty.');
    }
}
