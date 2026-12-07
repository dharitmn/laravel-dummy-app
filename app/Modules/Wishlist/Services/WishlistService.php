<?php

declare(strict_types=1);

namespace App\Modules\Wishlist\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\StorefrontCatalogService;
use App\Modules\Wishlist\Exceptions\WishlistRuleViolation;
use App\Modules\Wishlist\Models\Wishlist;
use App\Modules\Wishlist\Models\WishlistItem;
use Illuminate\Support\Collection;

/**
 * A shopper's saved products. Only sellable products can be added; an item whose product
 * stops being sellable stays in the list, marked unavailable.
 */
class WishlistService
{
    public function __construct(protected StorefrontCatalogService $catalog)
    {
    }

    public function for(ShopperAccount $shopper): Wishlist
    {
        return Wishlist::query()->firstOrCreate(['shopper_account_id' => $shopper->id]);
    }

    public function add(ShopperAccount $shopper, string $productUuid, ?string $variantUuid = null): WishlistItem
    {
        $product = $this->catalog->products()->where('uuid', $productUuid)->first()
            ?? throw new WishlistRuleViolation('This product is not available.');

        $variant = null;
        if ($variantUuid !== null) {
            $variant = $product->variants->firstWhere('uuid', $variantUuid)
                ?? throw new WishlistRuleViolation('This option is not available.');
        }

        $wishlist = $this->for($shopper);

        return WishlistItem::query()->firstOrCreate([
            'wishlist_id' => $wishlist->id,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
        ]);
    }

    public function remove(ShopperAccount $shopper, string $itemUuid): void
    {
        WishlistItem::query()
            ->where('uuid', $itemUuid)
            ->whereHas('wishlist', fn ($q) => $q->where('shopper_account_id', $shopper->id))
            ->delete();
    }

    /**
     * Items newest first, each with "product" set to the sellable product (stock attached)
     * or null when it can no longer be bought.
     *
     * @return Collection<int, array{item: WishlistItem, product: ?Product, variant: ?ProductVariant}>
     */
    public function items(ShopperAccount $shopper): Collection
    {
        $items = $this->for($shopper)->items()->with(['product', 'variant'])->get();

        $sellable = $this->catalog->products()->whereIn('products.id', $items->pluck('product_id'))->get()->keyBy('id');
        $this->catalog->attachStock($sellable->values());

        return $items->map(function (WishlistItem $item) use ($sellable) {
            $product = $sellable->get($item->product_id);

            return [
                'item' => $item,
                'product' => $product,
                'variant' => $item->variant_id ? $product?->variants->firstWhere('id', $item->variant_id) : null,
            ];
        });
    }
}
