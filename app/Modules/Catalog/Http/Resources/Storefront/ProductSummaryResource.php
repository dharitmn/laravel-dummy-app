<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Storefront;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product card. Expects StorefrontCatalogService::products() (active variants loaded,
 * "price_from" and stock attached).
 *
 * @mixin Product
 */
class ProductSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cheapest = $this->variants->sortBy(fn (ProductVariant $v) => (float) $v->price)->first();
        $image = $this->images->first();

        return [
            'id' => $this->uuid,
            'slug' => $this->slug,
            'name' => $this->name,
            'brand' => $this->brand?->is_active ? ['slug' => $this->brand->slug, 'name' => $this->brand->name] : null,
            'category' => ['slug' => $this->category->slug, 'name' => $this->category->name],
            'price_from' => self::money($this->price_from),
            'mrp' => self::money($cheapest?->mrp),
            'has_variants' => $this->variants->count() > 1,
            'in_stock' => $this->variants->contains(fn (ProductVariant $v) => ($v->available ?? 0) > 0),
            'is_featured' => $this->is_featured,
            'image' => $image ? ['url' => $image->url(), 'alt' => $image->alt ?: $this->name] : null,
            // Approved reviews only (decision D11).
            'rating' => [
                'average' => (int) $this->review_count > 0 ? round((float) $this->rating_average, 1) : null,
                'count' => (int) $this->review_count,
            ],
        ];
    }

    public static function money(mixed $value): ?string
    {
        return $value === null ? null : number_format((float) $value, 2, '.', '');
    }
}
