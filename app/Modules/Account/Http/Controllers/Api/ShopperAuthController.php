<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Api\LoginShopperRequest;
use App\Modules\Account\Http\Requests\Api\RegisterShopperRequest;
use App\Modules\Account\Http\Resources\ShopperAccountResource;
use App\Modules\Account\Services\ShopperAuthService;
use App\Modules\Cart\Services\CartService;
use App\Modules\Cart\Support\CartContext;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopperAuthController extends Controller
{
    use ApiResponses;

    public function __construct(
        protected ShopperAuthService $auth,
        protected CartService $carts,
    ) {
    }

    public function register(RegisterShopperRequest $request): JsonResponse
    {
        [$account, $token] = $this->auth->register(
            $request->safe()->only(['name', 'email', 'phone', 'password']),
            $request->string('device_name')->toString(),
        );

        // A guest cart sent with X-Cart-Token joins the new account's cart.
        $this->carts->merge($account, $request->header(CartContext::HEADER));

        return $this->created([
            'account' => new ShopperAccountResource($account),
            'token' => $token,
        ], 'Account created.');
    }

    public function login(LoginShopperRequest $request): JsonResponse
    {
        [$account, $token] = $this->auth->login(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->string('device_name')->toString(),
        );

        $this->carts->merge($account, $request->header(CartContext::HEADER));

        return $this->success([
            'account' => new ShopperAccountResource($account),
            'token' => $token,
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->revokeCurrentToken($request->user());

        return $this->success(null, 'Logged out.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success([
            'account' => new ShopperAccountResource($request->user()),
        ]);
    }
}
