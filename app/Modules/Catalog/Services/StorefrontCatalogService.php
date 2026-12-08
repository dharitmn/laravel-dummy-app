<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The catalog as shoppers see it, shared by the customer API, the storefront website and
 * the mobile app. A product is sellable when it is visible (published, active category),
 * its HSN code is active and it has at least one active variant (K22). Only active
 * variants are shown. Stock comes from the default warehouse.
 */
class StorefrontCatalogService
{
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'name'];

    public const MAX_PER_PAGE = 48;

    public function __construct(
        protected CategoryService $categories,
        protected StockService $stock,
        protected SettingsService $settings,
    ) {
    }

    /**
     * Sellable products with the relations a product card needs, the lowest active
     * variant price as "price_from" and the approved reviews' "review_count" and
     * "rating_average".
     */
    public function products(): Builder
    {
        return Product::query()
            ->visible()
            ->whereIn('category_id', $this->visibleCategoryIds())
            ->whereHas('hsnCode', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('variants', fn (Builder $query) => $query->where('is_active', true))
            ->withMin(['variants as price_from' => fn (Builder $query) => $query->where('is_active', true)], 'price')
            // Approved reviews only (decision D11).
            ->withCount(['reviews as review_count' => fn (Builder $query) => $query->where('status', 'approved')])
            ->withAvg(['reviews as rating_average' => fn (Builder $query) => $query->where('status', 'approved')], 'rating')
            ->with([
                'brand',
                'category',
                'images',
                'variants' => fn ($query) => $query->where('is_active', true),
            ]);
    }

    /**
     * @param  array{category?: ?string, brand?: ?string, q?: ?string, min_price?: mixed, max_price?: mixed, in_stock?: ?bool, featured?: ?bool, sort?: ?string, per_page?: ?int}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->products();

        if (filled($filters['category'] ?? null)) {
            $category = Category::query()->active()->where('slug', $filters['category'])->first();
            $ids = $category ? [$category->id, ...$this->categories->descendantIds($category)] : [];
            $query->whereIn('category_id', $ids);
        }

        if (filled($filters['brand'] ?? null)) {
            $slugs = array_filter(array_map('trim', explode(',', (string) $filters['brand'])));
            $query->whereHas('brand', fn (Builder $q) => $q->active()->whereIn('slug', $slugs));
        }

        if (filled($filters['q'] ?? null)) {
            $term = trim((string) $filters['q']);
            $query->where(fn (Builder $q) => $q->search($term)
                ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', "%{$term}%")));
        }

        $min = $filters['min_price'] ?? null;
        $max = $filters['max_price'] ?? null;
        if (filled($min) || filled($max)) {
            $query->whereHas('variants', fn (Builder $q) => $q->where('is_active', true)
                ->when(filled($min), fn (Builder $q) => $q->where('price', '>=', $min))
                ->when(filled($max), fn (Builder $q) => $q->where('price', '<=', $max)));
        }

        if (! empty($filters['in_stock'])) {
            $warehouseId = Warehouse::default()->id;
            $query->whereHas('variants', fn (Builder $q) => $q->where('is_active', true)
                ->whereHas('inventories', fn (Builder $i) => $i->where('warehouse_id', $warehouseId)
                    ->whereColumn('on_hand', '>', 'reserved')));
        }

        if (! empty($filters['featured'])) {
            $query->where('is_featured', true);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price_from')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price_from')->orderByDesc('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = min(self::MAX_PER_PAGE, max(1, (int) ($filters['per_page'] ?? 24)));
        $page = $query->paginate($perPage)->withQueryString();

        $this->attachStock($page->getCollection());

        return $page;
    }

    /**
     * @return Collection<int, Product>
     */
    public function latest(int $limit, bool $featuredOnly = false): Collection
    {
        $products = $this->products()
            ->when($featuredOnly, fn (Builder $q) => $q->where('is_featured', true))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $this->attachStock($products);
    }

    public function findBySlug(string $slug): ?Product
    {
        $product = $this->products()->where('slug', $slug)->first();

        if ($product === null) {
            return null;
        }

        $product->load([
            'hsnCode',
            'variants' => fn ($query) => $query->where('is_active', true)->with('attributeValues.attribute'),
        ]);
        $product->setAttribute('prices_include_gst', $this->pricesIncludeGst());
        $this->attachStock(collect([$product]));

        return $product;
    }

    /**
     * The sellable variants among $variantIds, keyed by variant id, each with its product
     * loaded and "available" set. Variants that are inactive, deleted or belong to a product
     * that is not sellable are left out. Used by the cart and checkout.
     *
     * @param  iterable<int>  $variantIds
     * @return Collection<int, ProductVariant>
     */
    public function sellableVariants(iterable $variantIds): Collection
    {
        $ids = collect($variantIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $productIds = ProductVariant::query()->whereIn('id', $ids)->where('is_active', true)->pluck('product_id');

        $products = $this->products()
            ->whereIn('products.id', $productIds)
            ->with(['hsnCode', 'variants' => fn ($query) => $query->where('is_active', true)->with('attributeValues.attribute')])
            ->get();
        $this->attachStock($products);

        return $products
            ->flatMap(fn (Product $product) => $product->variants->each(fn (ProductVariant $v) => $v->setRelation('product', $product)))
            ->filter(fn (ProductVariant $variant) => $ids->contains($variant->id))
            ->keyBy('id');
    }

    /**
     * Active categories as a nested tree. A category under an inactive parent is hidden
     * with its parent.
     *
     * @return list<array<string, mixed>>
     */
    public function categoryTree(): array
    {
        $byParent = Category::query()->active()
            ->orderBy('position')->orderBy('name')
            ->get()
            ->groupBy(fn (Category $category) => (int) $category->parent_id);

        $build = function (int $parentId) use (&$build, $byParent): array {
            return $byParent->get($parentId, collect())->map(fn (Category $category) => [
                'slug' => $category->slug,
                'name' => $category->name,
                'description' => $category->description,
                'children' => $build($category->id),
            ])->values()->all();
        };

        return $build(0);
    }

    /**
     * A category shoppers can open: active, with every ancestor active. Null otherwise.
     */
    public function findCategory(string $slug): ?Category
    {
        $category = Category::query()->active()->where('slug', $slug)->first();

        return $category !== null && in_array($category->id, $this->visibleCategoryIds(), true) ? $category : null;
    }

    /**
     * The subtree of the category tree under $slug (its "children" list), or [] if absent.
     *
     * @return list<array<string, mixed>>
     */
    public function childrenOf(string $slug): array
    {
        $find = function (array $nodes) use (&$find, $slug): ?array {
            foreach ($nodes as $node) {
                if ($node['slug'] === $slug) {
                    return $node['children'];
                }
                if (($found = $find($node['children'])) !== null) {
                    return $found;
                }
            }

            return null;
        };

        return $find($this->categoryTree()) ?? [];
    }

    /**
     * Ids of active categories whose ancestors are all active.
     *
     * @return list<int>
     */
    public function visibleCategoryIds(): array
    {
        $byParent = Category::query()->active()->get(['id', 'parent_id'])
            ->groupBy(fn (Category $category) => (int) $category->parent_id);
        $ids = [];
        $stack = [0];

        while ($stack !== []) {
            foreach ($byParent->get(array_pop($stack), []) as $category) {
                $ids[] = $category->id;
                $stack[] = $category->id;
            }
        }

        return $ids;
    }

    /**
     * @return Collection<int, Brand>
     */
    public function brands(): Collection
    {
        return Brand::query()->active()->orderBy('name')->get();
    }

    public function pricesIncludeGst(): bool
    {
        return (bool) $this->settings->get('tax.prices_include_gst', true);
    }

    /**
     * Sets "available" on every loaded active variant, from the default warehouse.
     *
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    public function attachStock(Collection $products): Collection
    {
        $variants = $products->flatMap(fn (Product $product) => $product->variants);

        if ($variants->isEmpty()) {
            return $products;
        }

        $levels = $this->stock->levelsFor($variants);

        $variants->each(fn (ProductVariant $variant) => $variant->setAttribute(
            'available',
            max(0, $levels[$variant->id]['available'] ?? 0),
        ));

        return $products;
    }
}
