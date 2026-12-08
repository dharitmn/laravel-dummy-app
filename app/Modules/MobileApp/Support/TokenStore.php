<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Support;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Keeps the customer app's credentials on the phone (decision D13): the shopper's API
 * token, a few account fields for display, and the guest cart token.
 *
 * Everything is written to one file in the app's private storage, encrypted with
 * Laravel's encrypter. On the phone its key (APP_KEY) is held by the Android Keystore or
 * iOS Keychain, so the file cannot be read off the device or by another app. Tokens are
 * never put in the session, the page, a URL or a log.
 */
#[Scoped]
class TokenStore
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function __construct(private ?string $path = null)
    {
        $this->path ??= storage_path('app/private/customer-app.credentials');
    }

    public function shopperToken(): ?string
    {
        return $this->read()['shopper_token'] ?? null;
    }

    public function signedIn(): bool
    {
        return $this->shopperToken() !== null;
    }

    /**
     * @return array{uuid?: string, name?: string, email?: string, phone?: ?string}
     */
    public function account(): array
    {
        return $this->read()['account'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $account  ShopperAccountResource from the API
     */
    public function signIn(string $token, array $account): void
    {
        $this->write([
            'shopper_token' => $token,
            'account' => array_intersect_key($account, array_flip(['uuid', 'name', 'email', 'phone'])),
            // The guest cart was merged into the shopper's cart by the server.
            'cart_token' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $account
     */
    public function updateAccount(array $account): void
    {
        $this->write(['account' => array_intersect_key($account, array_flip(['uuid', 'name', 'email', 'phone']))]);
    }

    public function signOut(): void
    {
        $this->write(['shopper_token' => null, 'account' => []]);
    }

    public function cartToken(): ?string
    {
        return $this->read()['cart_token'] ?? null;
    }

    public function putCartToken(string $token): void
    {
        $this->write(['cart_token' => $token]);
    }

    public function forgetCartToken(): void
    {
        $this->write(['cart_token' => null]);
    }

    public function onboarded(): bool
    {
        return (bool) ($this->read()['onboarded'] ?? false);
    }

    public function markOnboarded(): void
    {
        $this->write(['onboarded' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function read(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        if (! is_file($this->path)) {
            return $this->data = [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString((string) file_get_contents($this->path)), true);
        } catch (DecryptException) {
            // A file written with another key (a reinstall, a new APP_KEY) cannot be
            // read: start signed out rather than fail.
            $decoded = null;
        }

        return $this->data = is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function write(array $changes): void
    {
        $data = array_merge($this->read(), $changes);
        $directory = dirname($this->path);

        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        file_put_contents($this->path, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)), LOCK_EX);
        @chmod($this->path, 0600);

        $this->data = $data;
    }
}
