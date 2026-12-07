<?php

declare(strict_types=1);

namespace App\Modules\Shared\Enums;

use App\Models\User;

/**
 * Who an API token was issued to. The value is stored as the Sanctum token
 * ability, and route groups require the matching audience (see
 * EnsureTokenAudience), so staff and shopper tokens can never cross over.
 */
enum TokenAudience: string
{
    case Staff = 'staff';
    case Shopper = 'shopper';

    /**
     * The authenticatable model a token of this audience must belong to.
     *
     * @return class-string
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Staff => User::class,
            self::Shopper => \App\Modules\Account\Models\ShopperAccount::class,
        };
    }

    /**
     * Token lifetime in days, from config/auth.php (never hardcoded).
     */
    public function expirationDays(): int
    {
        return (int) config("auth.api_tokens.{$this->value}_expiration_days");
    }

    public function expiresAt(): \DateTimeInterface
    {
        return now()->addDays($this->expirationDays());
    }
}
