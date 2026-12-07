<?php

declare(strict_types=1);

namespace App\Modules\Cart\Models;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shopper's cart, or a guest cart found by the hash of its cart token. Guest carts
 * expire (shop.guest_cart_days) and are pruned daily.
 */
#[Fillable(['shopper_account_id', 'guest_token_hash', 'currency', 'expires_at'])]
class Cart extends Model
{
    use HasUuid, Prunable;

    protected $hidden = ['guest_token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function shopper(): BelongsTo
    {
        return $this->belongsTo(ShopperAccount::class, 'shopper_account_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    public function isGuest(): bool
    {
        return $this->shopper_account_id === null;
    }

    public function prunable(): Builder
    {
        return static::query()->whereNull('shopper_account_id')->where('expires_at', '<', now());
    }
}
