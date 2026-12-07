<?php

declare(strict_types=1);

namespace App\Modules\Cart\Http\Resources;

use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Support\CartLine;
use Illuminate\Support\Collection;

/**
 * The cart as the API shows it. Prices come from the live catalog on every read; a line
 * with a "problem" is left out of the subtotal and blocks checkout until it is fixed.
 */
final class CartResource
{
    /**
     * @param  Collection<int, CartLine>  $lines
     * @return array<string, mixed>
     */
    public static function make(?Cart $cart, Collection $lines, string $currency): array
    {
        $purchasable = $lines->filter(fn (CartLine $line) => $line->isPurchasable());

        return [
            'id' => $cart?->uuid,
            'currency' => $cart?->currency ?? $currency,
            'items' => $lines->map(fn (CartLine $line) => self::line($line))->all(),
            'item_count' => (int) $purchasable->sum(fn (CartLine $line) => $line->quantity()),
            'subtotal' => self::money($purchasable->sum(fn (CartLine $line) => $line->lineTotalPaise())),
            'has_problems' => $lines->contains(fn (CartLine $line) => ! $line->isPurchasable()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function line(CartLine $line): array
    {
        $variant = $line->variant ?? $line->item->variant;
        $product = $variant?->product;
        $image = $line->variant ? ($product->images->firstWhere('variant_id', $variant->id) ?? $product->images->first()) : null;

        return [
            'variant_id' => $variant?->uuid,
            'product' => $product ? [
                'id' => $product->uuid,
                'slug' => $product->slug,
                'name' => $product->name,
                'image' => $image ? ['url' => $image->url(), 'alt' => $image->alt ?: $product->name] : null,
            ] : null,
            'sku' => $variant?->sku,
            'label' => $line->variant?->label(),
            'quantity' => $line->quantity(),
            'unit_price' => $line->variant ? self::money($line->unitPricePaise()) : null,
            'mrp' => $line->variant?->mrp !== null ? number_format((float) $line->variant->mrp, 2, '.', '') : null,
            'line_total' => $line->variant ? self::money($line->lineTotalPaise()) : null,
            'in_stock' => $line->available > 0,
            'max_quantity' => $line->maxQuantity,
            'problem' => $line->problem,
        ];
    }

    public static function money(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}
