<?php

declare(strict_types=1);

namespace App\Modules\Cart\Support;

use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\ProductVariant;

/**
 * One cart item priced from the live catalog. $variant is null when the item can no
 * longer be sold. $problem is null for a line that can be checked out.
 */
final class CartLine
{
    public const UNAVAILABLE = 'unavailable';

    public const OUT_OF_STOCK = 'out_of_stock';

    public const INSUFFICIENT_STOCK = 'insufficient_stock';

    public const OVER_LIMIT = 'over_limit';

    public function __construct(
        public readonly CartItem $item,
        public readonly ?ProductVariant $variant,
        public readonly int $available,
        public readonly int $maxQuantity,
        public readonly ?string $problem,
    ) {
    }

    public function quantity(): int
    {
        return $this->item->quantity;
    }

    /** Unit price in paise, or null when the item is unavailable. */
    public function unitPricePaise(): ?int
    {
        return $this->variant ? (int) round((float) $this->variant->price * 100) : null;
    }

    public function lineTotalPaise(): int
    {
        return ($this->unitPricePaise() ?? 0) * $this->quantity();
    }

    public function isPurchasable(): bool
    {
        return $this->problem === null;
    }
}
