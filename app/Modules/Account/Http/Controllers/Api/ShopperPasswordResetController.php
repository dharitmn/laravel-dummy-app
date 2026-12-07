<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Shopper password reset on the shopper_accounts broker (own token table, own email).
 */
class ShopperPasswordResetController extends Controller
{
    use ApiResponses;

    /**
     * Always answers the same way, so the endpoint does not reveal which emails exist.
     */
    public function forgot(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::broker('shopper_accounts')->sendResetLink([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'is_active' => true,
        ]);

        return $this->success(null, 'If an account exists for that email, we have sent a password reset link.');
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::broker('shopper_accounts')->reset(
            [
                'email' => mb_strtolower(trim((string) $request->input('email'))),
                'token' => $request->input('token'),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (ShopperAccount $shopper, string $password) {
                $shopper->update(['password' => $password]);
                // A reset means the old password may be known to someone else.
                $shopper->tokens()->delete();

                activity('shopper-auth')->causedBy($shopper)->log('password_reset');
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return $this->success(null, 'Password reset. Sign in with your new password.');
    }
}
