<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Services\CartService;
use App\Modules\Cart\Support\CartLine;
use App\Modules\Marketing\Services\CouponService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    use ApiResponses;

    public function __construct(
        protected CouponService $coupons,
        protected CartService $carts,
    ) {
    }

    /**
     * Checks a code against the shopper's cart and returns the discount it would give.
     * Nothing is saved: send the code again with the checkout.
     */
    public function apply(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $shopper = $request->user();

        $subtotal = (int) $this->carts->lines($this->carts->find($shopper, null))
            ->filter(fn (CartLine $line) => $line->isPurchasable())
            ->sum(fn (CartLine $line) => $line->lineTotalPaise());

        ['coupon' => $coupon, 'discount' => $discount] = $this->coupons->evaluate($data['code'], $shopper, $subtotal);

        return $this->success([
            'code' => $coupon->code,
            'description' => $coupon->description,
            'subtotal' => number_format($subtotal / 100, 2, '.', ''),
            'discount' => number_format($discount / 100, 2, '.', ''),
        ], 'Coupon applied.');
    }
}
