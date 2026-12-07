<?php

namespace Tests\Feature\Cart;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Catalog\Models\Product;
use App\Modules\Wishlist\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 task 4.3: wishlists.
 */
class WishlistApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_shopper_can_save_list_and_remove_products(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $product = Product::factory()->published()->withVariant(['price' => '120.00'])->create();
        $client = $this->actingAsShopperToken($shopper);

        $id = $client->postJson('/api/v1/wishlist', ['product_id' => $product->uuid])->assertCreated()->json('data.id');
        // Saving twice keeps one item.
        $client->postJson('/api/v1/wishlist', ['product_id' => $product->uuid])->assertCreated()->assertJsonPath('data.id', $id);

        $client->getJson('/api/v1/wishlist')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.available', true)
            ->assertJsonPath('data.0.product.price_from', '120.00');

        $client->deleteJson("/api/v1/wishlist/{$id}")->assertOk();
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_a_variant_can_be_saved_and_must_belong_to_the_product(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $product = Product::factory()->published()->withVariant()->create();
        $other = Product::factory()->published()->withVariant()->create();
        $client = $this->actingAsShopperToken($shopper);

        $client->postJson('/api/v1/wishlist', ['product_id' => $product->uuid, 'variant_id' => $product->variants()->sole()->uuid])
            ->assertCreated();
        $client->postJson('/api/v1/wishlist', ['product_id' => $product->uuid, 'variant_id' => $other->variants()->sole()->uuid])
            ->assertUnprocessable();
    }

    public function test_products_that_are_not_for_sale_cannot_be_saved_and_saved_ones_are_marked(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $draft = Product::factory()->withVariant()->create();
        $product = Product::factory()->published()->withVariant()->create();
        $client = $this->actingAsShopperToken($shopper);

        $client->postJson('/api/v1/wishlist', ['product_id' => $draft->uuid])->assertUnprocessable();

        $client->postJson('/api/v1/wishlist', ['product_id' => $product->uuid])->assertCreated();
        $product->update(['status' => 'draft']);

        $client->getJson('/api/v1/wishlist')
            ->assertJsonPath('data.0.available', false)
            ->assertJsonPath('data.0.product.name', $product->name);
    }

    public function test_wishlists_are_private(): void
    {
        $owner = ShopperAccount::factory()->create();
        $product = Product::factory()->published()->withVariant()->create();
        $id = $this->actingAsShopperToken($owner)->postJson('/api/v1/wishlist', ['product_id' => $product->uuid])->json('data.id');

        $intruder = $this->actingAsShopperToken(ShopperAccount::factory()->create());
        $intruder->getJson('/api/v1/wishlist')->assertJsonCount(0, 'data');
        $intruder->deleteJson("/api/v1/wishlist/{$id}")->assertOk();

        $this->assertSame(1, WishlistItem::query()->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/wishlist')->assertUnauthorized();
    }
}
