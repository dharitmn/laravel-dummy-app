<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Shared\Enums\TokenAudience;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Validate API credentials and issue a Sanctum token for the device.
     *
     * @throws ValidationException
     */
    public function issueToken(string $email, string $password, string $deviceName): array
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => [__('Your account has been deactivated.')],
            ]);
        }

        // One token per device: re-login from the same device replaces the old token.
        $user->tokens()->where('name', $deviceName)->delete();

        // Staff tokens carry the staff ability and expire (config/auth.php api_tokens).
        $token = $user->createToken(
            $deviceName,
            [TokenAudience::Staff->value],
            TokenAudience::Staff->expiresAt(),
        )->plainTextToken;

        activity('auth')
            ->causedBy($user)
            ->withProperties(['device' => $deviceName])
            ->log('api_login');

        return [$user, $token];
    }

    public function revokeCurrentToken(User $user): void
    {
        $user->currentAccessToken()?->delete();

        activity('auth')->causedBy($user)->log('api_logout');
    }

    public function logoutWeb(): void
    {
        $user = Auth::user();

        Auth::guard('web')->logout();

        session()->invalidate();
        session()->regenerateToken();

        if ($user !== null) {
            activity('auth')->causedBy($user)->log('web_logout');
        }
    }
}
