<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Services\CartService;
use App\Modules\Checkout\Http\Requests\Api\CheckoutRequest;
use App\Modules\Checkout\Services\OrderPlacementService;
use App\Modules\Checkout\Services\PricingService;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    use ApiResponses;

    public const IDEMPOTENCY_HEADER = 'Idempotency-Key';

    public function __construct(
        protected CartService $carts,
        protected PricingService $pricing,
        protected OrderPlacementService $placement,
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

    /**
     * Places the order. Requires an Idempotency-Key header (8-100 characters); repeating
     * the request with the same key returns the first order with status 200.
     */
    public function store(CheckoutRequest $request): JsonResponse
    {
        $key = (string) $request->header(self::IDEMPOTENCY_HEADER, '');

        if (! preg_match('/^[A-Za-z0-9_.:-]{8,100}$/', $key)) {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Send an Idempotency-Key header of 8 to 100 letters, digits, dots, dashes, colons or underscores.'],
            ]);
        }

        ['order' => $order, 'created' => $created] = $this->placement->place(
            $request->user(),
            [
                'shipping_address' => $request->shippingAddress(),
                'billing_address' => $request->billingAddress(),
                'shipping_method' => $request->validated('shipping_method'),
                'coupon_code' => $request->validated('coupon_code'),
                'payment' => $request->paymentChoice(),
            ],
            $key,
            $request->validated(),
        );

        $data = new OrderResource($order->load(['items', 'addresses', 'histories']));

        return $created
            ? $this->created($data, $order->isCashOnDelivery() ? 'Order placed.' : 'Order placed. Complete the payment to confirm it.')
            : $this->success($data, 'Order already placed.');
    }
}
