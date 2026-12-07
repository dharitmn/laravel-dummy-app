<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;

/**
 * Stock levels of every live variant in one warehouse, including variants that never had
 * stock (they show zero). Used by the stock screen and the dashboard. Each row is a
 * ProductVariant with extra attributes: stock_on_hand, stock_reserved, stock_threshold
 * (the variant's own threshold, or null for the store default).
 */
class StockLevelQuery
{
    public function __construct(protected StockService $stock)
    {
    }

    public function query(Warehouse $warehouse): Builder
    {
        return ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereNull('products.deleted_at')
            ->leftJoin('inventories', function ($join) use ($warehouse) {
                $join->on('inventories.variant_id', '=', 'product_variants.id')
                    ->where('inventories.warehouse_id', '=', $warehouse->id);
            })
            ->select('product_variants.*')
            ->selectRaw('coalesce(inventories.on_hand, 0) as stock_on_hand')
            ->selectRaw('coalesce(inventories.reserved, 0) as stock_reserved')
            ->selectRaw('inventories.low_stock_threshold as stock_threshold');
    }

    /**
     * Keep only rows in the given status (StockService::STATUS_*).
     */
    public function whereStatus(Builder $query, string $status): Builder
    {
        $available = 'coalesce(inventories.on_hand, 0) - coalesce(inventories.reserved, 0)';
        $threshold = 'coalesce(inventories.low_stock_threshold, ?)';
        $default = $this->stock->defaultThreshold();

        return match ($status) {
            StockService::STATUS_OUT => $query->whereRaw("{$available} <= 0"),
            StockService::STATUS_LOW => $query->whereRaw("{$available} > 0")->whereRaw("{$available} <= {$threshold}", [$default]),
            StockService::STATUS_IN_STOCK => $query->whereRaw("{$available} > {$threshold}", [$default]),
            default => $query,
        };
    }

    public function search(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(fn (Builder $inner) => $inner
            ->where('products.name', 'like', $like)
            ->orWhere('product_variants.sku', 'like', $like));
    }

    /**
     * Counts for the dashboard, over active variants of published products only: those
     * are the ones shoppers can run out of.
     *
     * @return array{low: int, out: int}
     */
    public function summary(Warehouse $warehouse): array
    {
        $sellable = fn () => $this->query($warehouse)
            ->where('product_variants.is_active', true)
            ->where('products.status', ProductStatus::Published->value);

        return [
            'low' => $this->whereStatus($sellable(), StockService::STATUS_LOW)->count(),
            'out' => $this->whereStatus($sellable(), StockService::STATUS_OUT)->count(),
        ];
    }
}
