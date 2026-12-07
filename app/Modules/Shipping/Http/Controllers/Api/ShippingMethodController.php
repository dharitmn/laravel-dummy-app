<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Shared\Concerns\ApiResponses;
use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Http\JsonResponse;

/**
 * Active shipping methods for the storefront and app. The charge for a given cart comes
 * from POST /checkout/quote, which applies free-shipping thresholds.
 */
class ShippingMethodController extends Controller
{
    use ApiResponses;

    public function index(): JsonResponse
    {
        $money = fn ($value) => $value === null ? null : number_format((float) $value, 2, '.', '');

        return $this->success(ShippingMethod::query()->active()->ordered()->get()->map(fn (ShippingMethod $method) => [
            'code' => $method->code,
            'name' => $method->name,
            'description' => $method->description,
            'delivery_estimate' => $method->delivery_estimate,
            'rate' => $money($method->rate),
            'free_over_amount' => $money($method->free_over_amount),
            'is_cod_available' => $method->is_cod_available,
        ])->values()->all());
    }
}
