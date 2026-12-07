<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * One line of the append-only stock ledger. Written by StockService in the same
 * transaction as the inventory change; never updated or deleted.
 */
#[Fillable([
    'variant_id', 'warehouse_id', 'type', 'quantity', 'on_hand_after', 'reserved_after',
    'reason', 'note', 'reference_type', 'reference_id', 'user_id',
])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock movements are append-only and cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Stock movements are append-only and cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'reason' => AdjustmentReason::class,
            'quantity' => 'integer',
            'on_hand_after' => 'integer',
            'reserved_after' => 'integer',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
