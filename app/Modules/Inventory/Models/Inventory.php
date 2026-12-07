<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Stock of one variant in one warehouse. Change on_hand and reserved only through
 * StockService, which locks the row and writes a StockMovement for every change.
 *
 * available = on_hand - reserved: what checkout may still sell.
 */
#[Fillable(['variant_id', 'warehouse_id', 'on_hand', 'reserved', 'low_stock_threshold'])]
class Inventory extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'on_hand' => 'integer',
            'reserved' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /**
     * Stock quantities are recorded in stock_movements; only threshold edits are logged.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['low_stock_threshold'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('inventory');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function available(): int
    {
        return $this->on_hand - $this->reserved;
    }
}
