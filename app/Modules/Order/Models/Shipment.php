<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Models\User;
use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The shipment of an order: carrier, tracking and dates. One per order (decision A16:
 * an order ships whole; split shipments are not supported yet).
 */
#[Fillable(['order_id', 'carrier', 'tracking_number', 'tracking_url', 'shipped_at', 'delivered_at', 'created_by'])]
class Shipment extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
