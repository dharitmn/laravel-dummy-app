<?php

namespace Tests\Feature\Storefront;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Support\StorefrontCart;
use App\Modules\Wishlist\Models\WishlistItem;
use App\Modules\Wishlist\Services\WishlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;

/**
 * Phase 6.4: the storefront cart and wishlist pages (decision D10). They use the same
 * CartService and WishlistService as the customer API.
 */
class CartAndWishlistPagesTest extends TestCase
{
    use PlacesOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpStore();
    }

    private function productUrl(): string
    {
        return route('shop.products.show', $this->variant->product->slug);
    }

    public function test_the_product_page_offers_add_to_cart_and_save_to_wishlist(): void
    {
        $this->get($this->productUrl())->assertOk()
            ->assertSee('action="'.route('shop.cart.add').'"', false)
            ->assertSee('value="'.$this->variant->uuid.'"', false)
            ->assertSee('action="'.route('shop.wishlist.store').'"', false)
            ->assertSee('value="'.$this->variant->product->uuid.'"', false);
    }

    public function test_a_guest_adds_to_the_cart_and_sees_it(): void
    {
        $this->from($this->productUrl())
            ->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 2])
            ->assertRedirect('/cart')
            ->assertSessionHas('success', 'Added to cart.')
            ->assertSessionHas(StorefrontCart::SESSION_KEY);

        $this->get('/cart')->assertOk()
            ->assertSee($this->variant->product->name)
            ->assertSee('₹1,180.00')
            ->assertSee('name="robots" content="noindex"', false)
            // Header count.
            ->assertSee('Cart <span class="ml-1 rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">2</span>', false);

        // A second add goes to the same guest cart.
        $this->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 1])->assertRedirect('/cart');
        $this->assertSame(1, Cart::query()->count());
        $this->assertSame(3, (int) Cart::query()->sole()->items()->sum('quantity'));
    }

    public function test_quantities_are_updated_and_lines_removed(): void
    {
        $this->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 1]);

        $this->patch('/cart/items/'.$this->variant->uuid, ['quantity' => 4])->assertRedirect('/cart')->assertSessionHas('success', 'Cart updated.');
        $this->assertSame(4, (int) Cart::query()->sole()->items()->sum('quantity'));

        $this->patch('/cart/items/'.$this->variant->uuid, ['quantity' => 0])->assertRedirect('/cart');
        $this->assertSame(0, Cart::query()->sole()->items()->count());

        $this->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 1]);
        $this->delete('/cart/items/'.$this->variant->uuid)->assertRedirect('/cart')->assertSessionHas('success', 'Removed from cart.');
        $this->assertSame(0, Cart::query()->sole()->items()->count());

        $this->get('/cart')->assertOk()->assertSee('Your cart is empty.');
    }

    public function test_cart_rules_answer_with_an_error_toast(): void
    {
        $this->from($this->productUrl())
            ->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 11])
            ->assertRedirect($this->productUrl())
            ->assertSessionHas('error', 'You can buy at most 10 of this item.');

        $this->from($this->productUrl())
            ->post('/cart/items', ['variant_id' => fake()->uuid(), 'quantity' => 1])
            ->assertSessionHas('error', 'This item is not available.');

        $this->from($this->productUrl())
            ->post('/cart/items', ['variant_id' => 'not-a-uuid', 'quantity' => 0])
            ->assertSessionHasErrors(['variant_id', 'quantity']);

        // The line was never added, so it cannot be updated.
        $this->from('/cart')->patch('/cart/items/'.$this->variant->uuid, ['quantity' => 2])
            ->assertSessionHas('error', 'This item is not in your cart.');
    }

    public function test_a_line_that_can_no_longer_be_bought_blocks_checkout(): void
    {
        $this->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 2]);
        $this->variant->update(['is_active' => false]);

        $this->get('/cart')->assertOk()
            ->assertSee('This item is no longer available.')
            ->assertSee('Fix the items marked above to check out.');
    }

    public function test_a_shoppers_web_cart_is_the_same_cart_the_app_sees(): void
    {
        $this->actingAs($this->shopper, 'customer')
            ->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 2])
            ->assertRedirect('/cart')
            ->assertSessionMissing(StorefrontCart::SESSION_KEY);

        $this->actingAsShopperToken($this->shopper)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.item_count', 2)
            ->assertJsonPath('data.items.0.variant_id', $this->variant->uuid);
    }

    public function test_one_browser_cannot_see_another_browsers_cart(): void
    {
        $this->post('/cart/items', ['variant_id' => $this->variant->uuid, 'quantity' => 2]);
        $this->flushSession();

        $this->get('/cart')->assertOk()->assertSee('Your cart is empty.');
        $this->from('/cart')->delete('/cart/items/'.$this->variant->uuid)->assertSessionHas('error', 'Your cart is empty.');
        $this->assertSame(2, (int) Cart::query()->sole()->items()->sum('quantity'));
    }

    public function test_guests_are_asked_to_sign_in_for_the_wishlist(): void
    {
        $this->get('/wishlist')->assertRedirect('/login');
        $this->from($this->productUrl())->post('/wishlist', ['product_id' => $this->variant->product->uuid])->assertRedirect('/login');
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_a_shopper_saves_moves_to_cart_and_removes_wishlist_items(): void
    {
        $this->actingAs($this->shopper, 'customer');

        $this->from($this->productUrl())
            ->post('/wishlist', ['product_id' => $this->variant->product->uuid, 'variant_id' => $this->variant->uuid])
            ->assertRedirect($this->productUrl())
            ->assertSessionHas('success', 'Saved to your wishlist.');

        $item = WishlistItem::query()->sole();

        $this->get('/wishlist')->assertOk()
            ->assertSee($this->variant->product->name)
            ->assertSee('₹590.00')
            ->assertSee('action="'.route('shop.cart.add').'"', false);

        // The app sees the same wishlist.
        $this->actingAsShopperToken($this->shopper)->getJson('/api/v1/wishlist')->assertOk()->assertJsonPath('data.0.id', $item->uuid);

        $this->actingAs($this->shopper, 'customer')
            ->delete('/wishlist/'.$item->uuid)
            ->assertRedirect('/wishlist')
            ->assertSessionHas('success', 'Removed from your wishlist.');
        $this->assertSame(0, WishlistItem::query()->count());
        $this->get('/wishlist')->assertOk()->assertSee('Nothing saved yet.');
    }

    public function test_a_shopper_cannot_remove_another_shoppers_wishlist_item(): void
    {
        $other = ShopperAccount::factory()->create();
        $item = app(WishlistService::class)->add($other, $this->variant->product->uuid);

        $this->actingAs($this->shopper, 'customer')->delete('/wishlist/'.$item->uuid)->assertRedirect('/wishlist');

        $this->assertModelExists($item);
    }

    public function test_items_no_longer_for_sale_stay_listed_but_cannot_be_added(): void
    {
        app(WishlistService::class)->add($this->shopper, $this->variant->product->uuid, $this->variant->uuid);
        $this->variant->product->update(['status' => 'draft']);

        $this->actingAs($this->shopper, 'customer')->get('/wishlist')->assertOk()
            ->assertSee('No longer available')
            ->assertDontSee('action="'.route('shop.cart.add').'"', false);
    }
}
