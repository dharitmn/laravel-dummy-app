<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Inventory\Models\Inventory;
use App\Modules\Shared\Concerns\HasUuid;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A purchasable SKU of a product. Price and MRP are stored as decimal(12,2) and are
 * the only prices checkout may use (A7). Inventory is keyed by variant (Phase 3).
 */
#[Fillable(['product_id', 'sku', 'price', 'mrp', 'weight_grams', 'position', 'is_active'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasUuid, LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'weight_grams' => 'integer',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ProductVariantFactory
    {
        return ProductVariantFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['sku', 'price', 'mrp', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('catalog');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Stock per warehouse (Phase 3). Change it only through StockService.
     */
    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class, 'variant_id');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'variant_attribute_values', 'variant_id', 'attribute_value_id');
    }

    /**
     * "Red / XL", ordered by attribute; "Default" for a variant without attributes.
     */
    public function label(): string
    {
        $values = $this->attributeValues
            ->loadMissing('attribute')
            ->sortBy(fn (AttributeValue $value) => [$value->attribute->position, $value->attribute->name])
            ->pluck('value');

        return $values->isEmpty() ? 'Default' : $values->implode(' / ');
    }
}
