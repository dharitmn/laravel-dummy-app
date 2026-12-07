<?php

declare(strict_types=1);

namespace App\Modules\Account\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Shared\Enums\TokenAudience;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Registration and token authentication for shoppers (mobile app API).
 * Website (session) login on the `customer` guard arrives with the storefront.
 */
class ShopperAuthService
{
    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $data
     * @return array{0: ShopperAccount, 1: string} the account and a plain-text token
     */
    public function register(array $data, string $deviceName): array
    {
        return DB::transaction(function () use ($data, $deviceName) {
            $account = ShopperAccount::query()->create([
                'name' => $data['name'],
                'email' => $this->normaliseEmail($data['email']),
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => true,
            ]);

            activity('shopper-auth')->causedBy($account)->log('registered');

            return [$account, $this->issueToken($account, $deviceName)];
        });
    }

    /**
     * @return array{0: ShopperAccount, 1: string}
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, string $deviceName): array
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

        activity('shopper-auth')
            ->causedBy($account)
            ->withProperties(['device' => $deviceName])
            ->log('api_login');

        return [$account, $this->issueToken($account, $deviceName)];
    }

    public function revokeCurrentToken(ShopperAccount $account): void
    {
        $account->currentAccessToken()?->delete();

        activity('shopper-auth')->causedBy($account)->log('api_logout');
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
