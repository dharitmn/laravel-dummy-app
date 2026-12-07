<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use Database\Factories\WarehouseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A stock location. The store starts with one default warehouse, created by the
 * migration (decision D6); stock screens and StockService use it unless told otherwise.
 */
#[Fillable(['name', 'code', 'state_code', 'is_default', 'is_active'])]
class Warehouse extends Model
{
    /** @use HasFactory<WarehouseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): WarehouseFactory
    {
        return WarehouseFactory::new();
    }

    /**
     * The default warehouse. Always exists: the migration creates it.
     */
    public static function default(): self
    {
        return static::query()->where('is_default', true)->orderBy('id')->firstOrFail();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }
}
