<?php

declare(strict_types=1);

namespace App\Modules\Wishlist\Models;

use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['shopper_account_id'])]
class Wishlist extends Model
{
    public function shopper(): BelongsTo
    {
        return $this->belongsTo(ShopperAccount::class, 'shopper_account_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class)->latest('id');
    }
}
