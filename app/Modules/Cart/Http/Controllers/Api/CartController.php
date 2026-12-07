<?php

declare(strict_types=1);

namespace App\Modules\Cart\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Exceptions\CartRuleViolation;
use App\Modules\Cart\Http\Requests\Api\CartItemRequest;
use App\Modules\Cart\Http\Resources\CartResource;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartService;
use App\Modules\Cart\Support\CartContext;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cart for guests (X-Cart-Token header) and shoppers (bearer token). A new guest cart
 * returns its token once, as data.cart_token.
 */
class CartController extends Controller
{
    use ApiResponses;

    public function __construct(protected CartService $carts)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $context = CartContext::from($request);

        return $this->respond($this->carts->find($context->shopper, $context->guestToken));
    }

    public function store(CartItemRequest $request): JsonResponse
    {
        $context = CartContext::from($request);
        $variant = $this->variant($request->string('variant_id')->toString());

        [$cart, $newToken] = $this->carts->findOrCreate($context->shopper, $context->guestToken);
        $this->carts->add($cart, $variant, $request->integer('quantity'));

        return $this->respond($cart, 'Added to cart.', $newToken, 201);
    }

    public function update(CartItemRequest $request, string $variant): JsonResponse
    {
        $cart = $this->existingCart($request);
        $this->carts->update($cart, $this->variant($variant), $request->integer('quantity'));

        return $this->respond($cart, 'Cart updated.');
    }

    public function destroy(Request $request, string $variant): JsonResponse
    {
        $cart = $this->existingCart($request);
        $this->carts->remove($cart, $this->variant($variant));

        return $this->respond($cart, 'Removed from cart.');
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->existingCart($request);
        $this->carts->clear($cart);

        return $this->respond($cart, 'Cart emptied.');
    }

    /**
     * Shopper only: move the guest cart named by X-Cart-Token into the shopper's cart.
     */
    public function merge(Request $request): JsonResponse
    {
        $cart = $this->carts->merge($request->user(), $request->header(CartContext::HEADER));

        return $this->respond($cart, 'Cart merged.');
    }

    private function respond(?Cart $cart, ?string $message = null, ?string $newToken = null, int $status = 200): JsonResponse
    {
        $data = CartResource::make($cart, $this->carts->lines($cart), $this->carts->currency());

        if ($newToken !== null) {
            $data['cart_token'] = $newToken;
        }

        return $this->success($data, $message, $status);
    }

    private function existingCart(Request $request): Cart
    {
        $context = CartContext::from($request);

        return $this->carts->find($context->shopper, $context->guestToken)
            ?? throw new CartRuleViolation('Your cart is empty.');
    }

    private function variant(string $uuid): ProductVariant
    {
        return ProductVariant::query()->where('uuid', $uuid)->first()
            ?? throw new CartRuleViolation('This item is not available.');
    }
}
