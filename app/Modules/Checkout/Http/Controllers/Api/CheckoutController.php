<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Services\CartService;
use App\Modules\Checkout\Http\Requests\Api\CheckoutRequest;
use App\Modules\Checkout\Services\PricingService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    use ApiResponses;

    public function __construct(
        protected CartService $carts,
        protected PricingService $pricing,
    ) {
    }

    /**
     * Prices the shopper's cart for the chosen address, shipping method, coupon and
     * payment method. Nothing is reserved or saved.
     */
    public function quote(CheckoutRequest $request): JsonResponse
    {
        $shopper = $request->user();

        $quote = $this->pricing->quote(
            $shopper,
            $this->carts->lines($this->carts->find($shopper, null)),
            $request->shippingAddress(),
            $request->billingAddress(),
            $request->validated('shipping_method'),
            $request->validated('coupon_code'),
            $request->paymentChoice(),
            currency: $this->carts->currency(),
        );

        return $this->success($quote->toArray());
    }
}
