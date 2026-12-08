<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Shared\Concerns\HasUuid;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A sellable product. Prices, SKUs and stock live on its variants; every product has
 * at least one variant (A7). Status changes go through ProductService.
 */
#[Fillable([
    'category_id', 'brand_id', 'hsn_code_id', 'name', 'slug', 'description',
    'status', 'is_featured', 'published_at',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasUuid, LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'category_id', 'brand_id', 'hsn_code_id', 'status', 'is_featured', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('catalog');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function hsnCode(): BelongsTo
    {
        return $this->belongsTo(HsnCode::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id')->orderBy('position')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /** Reviews in every state; use ProductReview::approved() for published ones (D11). */
    public function reviews(): HasMany
    {
        return $this->hasMany(\App\Modules\Review\Models\ProductReview::class);
    }

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Published;
    }

    /**
     * Published products in an active category, for the storefront and customer API.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->where('name', 'like', "%{$term}%")
                ->orWhereHas('variants', fn (Builder $query) => $query->where('sku', 'like', "%{$term}%"))
        ));
    }
}
