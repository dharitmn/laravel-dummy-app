<?php

declare(strict_types=1);

namespace App\Modules\Account\Models;

use App\Modules\Account\Notifications\ShopperResetPasswordNotification;
use App\Modules\Shared\Concerns\HasUuid;
use Database\Factories\ShopperAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * An e-commerce customer. Authenticates on the `customer` guard (website) or with
 * Sanctum tokens carrying the `shopper` ability (mobile app). Never has Spatie
 * roles: access to shopper data is decided by ownership policies (decision D2).
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $email
 * @property bool $is_active
 */
#[Fillable(['name', 'email', 'phone', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class ShopperAccount extends Authenticatable
{
    /** @use HasFactory<ShopperAccountFactory> */
    use HasApiTokens, HasFactory, HasUuid, Notifiable, SoftDeletes;

    protected $table = 'shopper_accounts';

    protected static function newFactory(): ShopperAccountFactory
    {
        return ShopperAccountFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(ShopperAddress::class);
    }

    /**
     * Shoppers get their own reset email and link, never the staff one (K18).
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ShopperResetPasswordNotification($token));
    }
}
