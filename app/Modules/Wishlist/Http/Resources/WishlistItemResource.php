<?php

declare(strict_types=1);

namespace App\Modules\Wishlist\Http\Resources;

use App\Modules\Catalog\Http\Resources\Storefront\ProductSummaryResource;
use Illuminate\Http\Request;

/**
 * One wishlist row as the API and the storefront website show it. Takes a row from
 * WishlistService::items(): "product" is the sellable product or null when it can no
 * longer be bought.
 */
final class WishlistItemResource
{
    /**
     * @param  array{item: \App\Modules\Wishlist\Models\WishlistItem, product: ?\App\Modules\Catalog\Models\Product, variant: ?\App\Modules\Catalog\Models\ProductVariant}  $row
     * @return array<string, mixed>
     */
    public static function make(array $row, Request $request): array
    {
        $item = $row['item'];

        return [
            'id' => $item->uuid,
            'available' => $row['product'] !== null && ($item->variant_id === null || $row['variant'] !== null),
            'product' => $row['product']
                ? (new ProductSummaryResource($row['product']))->resolve($request)
                : ['id' => $item->product?->uuid, 'name' => $item->product?->name],
            'variant' => $item->variant ? [
                'id' => $item->variant->uuid,
                'label' => $row['variant']?->label(),
                'price' => $row['variant'] ? ProductSummaryResource::money($row['variant']->price) : null,
                'in_stock' => ($row['variant']?->available ?? 0) > 0,
            ] : null,
            'added_at' => $item->created_at?->toIso8601String(),
        ];
    }
}
