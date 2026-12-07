<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A copy of the shopper's address taken when the order was placed.
 */
#[Fillable([
    'order_id', 'type', 'recipient_name', 'phone', 'line1', 'line2', 'landmark', 'city', 'state_code',
    'state_name', 'postal_code', 'country', 'gstin',
])]
class OrderAddress extends Model
{
    public const SHIPPING = 'shipping';

    public const BILLING = 'billing';

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
