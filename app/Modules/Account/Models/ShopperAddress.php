<?php

declare(strict_types=1);

namespace App\Modules\Account\Models;

use App\Modules\Shared\Concerns\HasUuid;
use Database\Factories\ShopperAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An address in a shopper's address book. Orders keep their own copy (order_addresses).
 */
#[Fillable([
    'shopper_account_id', 'label', 'recipient_name', 'phone', 'line1', 'line2', 'landmark',
    'city', 'state_code', 'postal_code', 'country', 'gstin', 'is_default_shipping', 'is_default_billing',
])]
class ShopperAddress extends Model
{
    /** @use HasFactory<ShopperAddressFactory> */
    use HasFactory, HasUuid, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_default_shipping' => 'boolean',
            'is_default_billing' => 'boolean',
        ];
    }

    protected static function newFactory(): ShopperAddressFactory
    {
        return ShopperAddressFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function shopper(): BelongsTo
    {
        return $this->belongsTo(ShopperAccount::class, 'shopper_account_id');
    }

    public function stateName(): ?string
    {
        return config('india.gst_states')[$this->state_code] ?? null;
    }
}
