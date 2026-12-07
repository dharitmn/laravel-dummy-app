<?php

declare(strict_types=1);

namespace App\Modules\Cart\Support;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartService;
use Illuminate\Support\Facades\Auth;

/**
 * The storefront website's cart for this request: the signed-in shopper's (guard
 * "customer"), or a guest cart whose token is kept in the session. The website's
 * counterpart of CartContext (which reads a bearer token and the X-Cart-Token header);
 * both hand the cart to the same CartService.
 */
class StorefrontCart
{
    public const SESSION_KEY = 'cart.guest_token';

    public function __construct(protected CartService $carts)
    {
    }

    public function shopper(): ?ShopperAccount
    {
        $user = Auth::guard('customer')->user();

        return $user instanceof ShopperAccount ? $user : null;
    }

    /**
     * The cart if there is one; never creates it.
     */
    public function current(): ?Cart
    {
        return $this->carts->find($this->shopper(), $this->guestToken());
    }

    /**
     * The cart to write to, created if needed (a new guest token is kept in the session).
     */
    public function forWriting(): Cart
    {
        [$cart, $token] = $this->carts->findOrCreate($this->shopper(), $this->guestToken());

        if ($token !== null) {
            session()->put(self::SESSION_KEY, $token);
        }

        return $cart;
    }

    /**
     * After sign-in or sign-up: the guest cart of this browser joins the account's cart.
     */
    public function adoptGuestCart(ShopperAccount $shopper): void
    {
        $this->carts->merge($shopper, $this->guestToken());
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Number of units in the cart, for the header.
     */
    public function count(): int
    {
        $cart = $this->current();

        return $cart === null ? 0 : (int) $cart->items()->sum('quantity');
    }

    protected function guestToken(): ?string
    {
        $token = session()->get(self::SESSION_KEY);

        return is_string($token) ? $token : null;
    }
}
