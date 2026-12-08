<?php

declare(strict_types=1);

namespace App\Modules\Cart\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Cart\Exceptions\CartRuleViolation;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Support\CartLine;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\StorefrontCatalogService;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carts for shoppers and guests (decision A7). Items hold a variant and a quantity only;
 * every read prices them from the live catalog. Adding checks that the variant is for
 * sale and in stock, but a cart never reserves stock: checkout checks again under lock.
 */
class CartService
{
    public function __construct(
        protected StorefrontCatalogService $catalog,
        protected SettingsService $settings,
    ) {
    }

    public function maxPerLine(): int
    {
        return max(1, (int) config('shop.max_quantity_per_line'));
    }

    public function find(?ShopperAccount $shopper, ?string $guestToken): ?Cart
    {
        if ($shopper !== null) {
            return Cart::query()->where('shopper_account_id', $shopper->id)->first();
        }

        return $this->findGuest($guestToken);
    }

    public function findGuest(?string $guestToken): ?Cart
    {
        if (blank($guestToken)) {
            return null;
        }

        return Cart::query()
            ->whereNull('shopper_account_id')
            ->where('guest_token_hash', self::hash($guestToken))
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * The cart to write to, created if needed. For a new guest cart the plain token is
     * returned once; the client sends it back in the X-Cart-Token header.
     *
     * @return array{0: Cart, 1: ?string}
     */
    public function findOrCreate(?ShopperAccount $shopper, ?string $guestToken): array
    {
        if ($shopper !== null) {
            return [Cart::query()->firstOrCreate(['shopper_account_id' => $shopper->id], ['currency' => $this->currency()]), null];
        }

        if ($cart = $this->findGuest($guestToken)) {
            return [$cart, null];
        }

        $token = Str::random(48);
        $cart = Cart::query()->create([
            'guest_token_hash' => self::hash($token),
            'currency' => $this->currency(),
            'expires_at' => $this->guestExpiry(),
        ]);

        return [$cart, $token];
    }

    /**
     * The variant a shopper named by its public id. Whether it can be bought is checked
     * when it is added (checkedQuantity) and on every read (lines).
     */
    public function variant(string $uuid): ProductVariant
    {
        return ProductVariant::query()->where('uuid', $uuid)->first()
            ?? throw new CartRuleViolation('This item is not available.');
    }

    /**
     * Adds $quantity to the line for $variant (creating it).
     */
    public function add(Cart $cart, ProductVariant $variant, int $quantity): CartItem
    {
        return DB::transaction(function () use ($cart, $variant, $quantity) {
            $item = CartItem::query()->firstOrNew(['cart_id' => $cart->id, 'variant_id' => $variant->id]);
            $item->quantity = $this->checkedQuantity($variant, ($item->exists ? $item->quantity : 0) + $quantity);
            $item->save();
            $this->touch($cart);

            return $item;
        });
    }

    /**
     * Sets the quantity of an existing line; zero removes it.
     */
    public function update(Cart $cart, ProductVariant $variant, int $quantity): ?CartItem
    {
        $item = CartItem::query()->where('cart_id', $cart->id)->where('variant_id', $variant->id)->first()
            ?? throw new CartRuleViolation('This item is not in your cart.');

        if ($quantity <= 0) {
            $this->remove($cart, $variant);

            return null;
        }

        $item->update(['quantity' => $this->checkedQuantity($variant, $quantity)]);
        $this->touch($cart);

        return $item;
    }

    public function remove(Cart $cart, ProductVariant $variant): void
    {
        CartItem::query()->where('cart_id', $cart->id)->where('variant_id', $variant->id)->delete();
        $this->touch($cart);
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $this->touch($cart);
    }

    /**
     * Moves a guest cart into the shopper's cart (after login or registration). Quantities
     * of the same variant are added up to the per-line limit; stock is checked at checkout.
     * An unknown or expired token is ignored.
     */
    public function merge(ShopperAccount $shopper, ?string $guestToken): ?Cart
    {
        $guest = $this->findGuest($guestToken);

        if ($guest === null) {
            return $this->find($shopper, null);
        }

        return DB::transaction(function () use ($shopper, $guest) {
            $cart = Cart::query()->where('shopper_account_id', $shopper->id)->lockForUpdate()->first();

            if ($cart === null) {
                $guest->update(['shopper_account_id' => $shopper->id, 'guest_token_hash' => null, 'expires_at' => null]);

                return $guest;
            }

            foreach ($guest->items as $guestItem) {
                $item = CartItem::query()->firstOrNew(['cart_id' => $cart->id, 'variant_id' => $guestItem->variant_id]);
                $item->quantity = min($this->maxPerLine(), ($item->exists ? $item->quantity : 0) + $guestItem->quantity);
                $item->save();
            }

            $guest->delete();
            $cart->touch();

            return $cart;
        });
    }

    /**
     * The cart's items priced from the live catalog, in the order they were added.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(?Cart $cart): Collection
    {
        if ($cart === null) {
            return collect();
        }

        $items = $cart->items()->with('variant.product')->get();
        $sellable = $this->catalog->sellableVariants($items->pluck('variant_id'));
        $cap = $this->maxPerLine();

        return $items->map(function (CartItem $item) use ($sellable, $cap) {
            $variant = $sellable->get($item->variant_id);
            $available = (int) ($variant?->available ?? 0);

            $problem = match (true) {
                $variant === null => CartLine::UNAVAILABLE,
                $available <= 0 => CartLine::OUT_OF_STOCK,
                $item->quantity > $available => CartLine::INSUFFICIENT_STOCK,
                $item->quantity > $cap => CartLine::OVER_LIMIT,
                default => null,
            };

            return new CartLine($item, $variant, $available, $variant ? min($cap, $available) : 0, $problem);
        })->values();
    }

    public function currency(): string
    {
        return strtoupper((string) $this->settings->get('app.currency', 'INR'));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private function checkedQuantity(ProductVariant $variant, int $quantity): int
    {
        $sellable = $this->catalog->sellableVariants([$variant->id])->get($variant->id)
            ?? throw new CartRuleViolation('This item is not available.');

        $available = (int) $sellable->available;
        $cap = $this->maxPerLine();

        if ($available <= 0) {
            throw new CartRuleViolation('This item is out of stock.');
        }

        if ($quantity > $cap) {
            throw new CartRuleViolation("You can buy at most {$cap} of this item.");
        }

        if ($quantity > $available) {
            throw new CartRuleViolation("Only {$available} left in stock.");
        }

        return $quantity;
    }

    private function touch(Cart $cart): void
    {
        $cart->isGuest() ? $cart->update(['expires_at' => $this->guestExpiry()]) : $cart->touch();
    }

    private function guestExpiry(): Carbon
    {
        return now()->addDays(max(1, (int) config('shop.guest_cart_days')));
    }
}
