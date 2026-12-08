<?php

declare(strict_types=1);

namespace App\Modules\Account\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Shared\Enums\TokenAudience;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Shopper sign-up, sign-in and password reset, shared by the customer API (tokens) and the
 * storefront website (the session guard "customer", decision D10).
 */
class ShopperAuthService
{
    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $data
     */
    public function createAccount(array $data): ShopperAccount
    {
        return DB::transaction(function () use ($data) {
            $account = ShopperAccount::query()->create([
                'name' => $data['name'],
                'email' => $this->normaliseEmail($data['email']),
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => true,
            ]);

            activity('shopper-auth')->causedBy($account)->log('registered');

            return $account;
        });
    }

    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $data
     * @return array{0: ShopperAccount, 1: string} the account and a plain-text token
     */
    public function register(array $data, string $deviceName): array
    {
        $account = $this->createAccount($data);

        return [$account, $this->issueToken($account, $deviceName)];
    }

    /**
     * Checks the email and password of an active account and records the sign-in.
     *
     * @param  array<string, mixed>  $properties  extra activity log properties
     *
     * @throws ValidationException
     */
    public function authenticate(string $email, string $password, string $event, array $properties = []): ShopperAccount
    {
        /** @var ShopperAccount|null $account */
        $account = ShopperAccount::query()->where('email', $this->normaliseEmail($email))->first();

        if ($account === null || ! Hash::check($password, $account->password)) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        if (! $account->is_active) {
            throw ValidationException::withMessages(['email' => [__('Your account has been deactivated.')]]);
        }

        $account->forceFill(['last_login_at' => now()])->save();

        activity('shopper-auth')->causedBy($account)->withProperties($properties)->log($event);

        return $account;
    }

    /**
     * @return array{0: ShopperAccount, 1: string}
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, string $deviceName): array
    {
        $account = $this->authenticate($email, $password, 'api_login', ['device' => $deviceName]);

        return [$account, $this->issueToken($account, $deviceName)];
    }

    /**
     * @param  array{name: string, phone?: ?string}  $data
     */
    public function updateProfile(ShopperAccount $shopper, array $data): ShopperAccount
    {
        $shopper->update($data);

        return $shopper;
    }

    /**
     * Sets a new password and signs out every app token except $keepTokenId (the API call's
     * own token; null from the website, which keeps its session instead).
     */
    public function changePassword(ShopperAccount $shopper, string $password, int|string|null $keepTokenId = null): void
    {
        $shopper->update(['password' => $password]);
        $shopper->tokens()->when($keepTokenId !== null, fn ($query) => $query->whereKeyNot($keepTokenId))->delete();

        activity('shopper-auth')->causedBy($shopper)->log('password_changed');
    }

    public function revokeCurrentToken(ShopperAccount $account): void
    {
        $account->currentAccessToken()?->delete();

        activity('shopper-auth')->causedBy($account)->log('api_logout');
    }

    /**
     * Sends a reset link to an active account. Says nothing about whether the email exists.
     */
    public function sendResetLink(string $email): void
    {
        Password::broker('shopper_accounts')->sendResetLink([
            'email' => $this->normaliseEmail($email),
            'is_active' => true,
        ]);
    }

    /**
     * Sets a new password from a reset token and signs the account out of the app.
     *
     * @throws ValidationException
     */
    public function resetPassword(string $email, string $token, string $password): void
    {
        $status = Password::broker('shopper_accounts')->reset(
            [
                'email' => $this->normaliseEmail($email),
                'token' => $token,
                'password' => $password,
                'password_confirmation' => $password,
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
    }

    /**
     * One token per device: logging in again from the same device replaces it.
     */
    protected function issueToken(ShopperAccount $account, string $deviceName): string
    {
        $account->tokens()->where('name', $deviceName)->delete();

        return $account->createToken(
            $deviceName,
            [TokenAudience::Shopper->value],
            TokenAudience::Shopper->expiresAt(),
        )->plainTextToken;
    }

    protected function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
