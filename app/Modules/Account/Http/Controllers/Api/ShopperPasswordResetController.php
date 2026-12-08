<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Account\Services\ShopperAuthService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Shopper password reset on the shopper_accounts broker (own token table, own email).
 * The storefront reset pages call the same ShopperAuthService methods.
 */
class ShopperPasswordResetController extends Controller
{
    use ApiResponses;

    public function __construct(protected ShopperAuthService $auth)
    {
    }

    /**
     * Always answers the same way, so the endpoint does not reveal which emails exist.
     */
    public function forgot(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $this->auth->sendResetLink((string) $request->input('email'));

        return $this->success(null, 'If an account exists for that email, we have sent a password reset link.');
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $this->auth->resetPassword((string) $request->input('email'), (string) $request->input('token'), (string) $request->input('password'));

        return $this->success(null, 'Password reset. Sign in with your new password.');
    }
}
