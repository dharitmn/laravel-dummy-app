<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Exceptions\CatalogRuleViolation;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Support\Slug;
use Illuminate\Support\Facades\DB;

/**
 * Products and their publish workflow: draft -> published -> draft or archived.
 * A new product is always a draft with one variant (A7).
 */
class ProductService
{
    public function __construct(protected ProductVariantService $variants)
    {
    }

    /**
     * @param  array<string, mixed>  $data  product fields plus "variant" (sku, price, mrp,
     *                                      weight_grams, attribute_value_ids)
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $variant = $data['variant'];
            unset($data['variant']);

            $data['slug'] = Slug::unique(Product::class, $data['slug'] ?? $data['name']);
            $data['status'] = ProductStatus::Draft;
            $data['published_at'] = null;

            $product = Product::query()->create($data);
            $this->variants->create($product, $variant);

            return $product;
        });
    }

    public function update(Product $product, array $data): Product
    {
        unset($data['status'], $data['published_at']);

        $data['slug'] = Slug::unique(Product::class, $data['slug'] ?? $data['name'], $product->id);

        $product->update($data);

        return $product;
    }

    /**
     * Soft delete. Variants and images stay so past orders can still refer to them.
     */
    public function delete(Product $product): void
    {
        $product->delete();
    }

    /**
     * Make the product visible to shoppers. Refused unless it can actually be sold:
     * an active variant with a price, an active category and an active HSN code.
     */
    public function publish(Product $product): Product
    {
        $problems = $this->publishProblems($product);

        if ($problems !== []) {
            throw new CatalogRuleViolation('Cannot publish: '.implode(' ', $problems));
        }

        $product->update([
            'status' => ProductStatus::Published,
            'published_at' => $product->published_at ?? now(),
        ]);

        return $product;
    }

    public function unpublish(Product $product): Product
    {
        $product->update(['status' => ProductStatus::Draft]);

        return $product;
    }

    public function archive(Product $product): Product
    {
        $product->update(['status' => ProductStatus::Archived]);

        return $product;
    }

    /**
     * Reasons the product cannot be published; empty when it can.
     *
     * @return list<string>
     */
    public function publishProblems(Product $product): array
    {
        $product->loadMissing(['category', 'hsnCode']);
        $problems = [];

        if (! $product->variants()->where('is_active', true)->where('price', '>', 0)->exists()) {
            $problems[] = 'it needs at least one active variant with a price.';
        }

        if (! $product->category?->is_active) {
            $problems[] = 'its category is inactive.';
        }

        if (! $product->hsnCode?->is_active) {
            $problems[] = 'its HSN code is inactive.';
        }

        return $problems;
    }
}
