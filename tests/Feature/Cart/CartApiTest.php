<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Cart\Models\Cart;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 task 4.3: guest and shopper carts.
 */
class CartApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.max_quantity_per_line' => 5, 'shop.guest_cart_days' => 30]);
    }

    private function variant(string $price = '250.00', int $stock = 10, array $product = []): ProductVariant
    {
        $variant = Product::factory()->published()->withVariant(['price' => $price])->create($product)->variants()->sole();

        if ($stock > 0) {
            app(StockService::class)->adjust($variant, $stock, AdjustmentReason::Received);
        }

        return $variant;
    }

    private function addAsGuest(ProductVariant $variant, int $quantity, ?string $token = null)
    {
        return $this->withHeaders($token ? ['X-Cart-Token' => $token] : [])
            ->postJson('/api/v1/cart/items', ['variant_id' => $variant->uuid, 'quantity' => $quantity]);
    }

    public function test_a_guest_gets_a_cart_token_and_server_side_prices(): void
    {
        $variant = $this->variant('250.00');

        $response = $this->addAsGuest($variant, 2)
            ->assertCreated()
            ->assertJsonPath('data.items.0.variant_id', $variant->uuid)
            ->assertJsonPath('data.items.0.unit_price', '250.00')
            ->assertJsonPath('data.items.0.line_total', '500.00')
            ->assertJsonPath('data.subtotal', '500.00')
            ->assertJsonPath('data.item_count', 2)
            ->assertJsonPath('data.currency', 'INR');

        $token = $response->json('data.cart_token');
        $this->assertNotEmpty($token);
        // Only a hash of the token is stored.
        $this->assertNull(Cart::query()->where('guest_token_hash', $token)->first());

        // Adding again with the token uses the same cart and returns no new token.
        $this->addAsGuest($variant, 1, $token)
            ->assertCreated()
            ->assertJsonMissingPath('data.cart_token')
            ->assertJsonPath('data.items.0.quantity', 3);
        $this->assertSame(1, Cart::query()->count());

        // A price change shows on the next read: nothing is stored on the item.
        $variant->update(['price' => '300.00']);
        $this->withHeaders(['X-Cart-Token' => $token])->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.subtotal', '900.00');
    }

    public function test_client_prices_are_ignored(): void
    {
        $variant = $this->variant('250.00');

        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->uuid, 'quantity' => 1, 'price' => '1.00'])
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '250.00');
    }

    public function test_quantity_is_limited_by_stock_and_the_per_line_cap(): void
    {
        $variant = $this->variant(stock: 3);
        $token = $this->addAsGuest($variant, 2)->json('data.cart_token');

        $this->addAsGuest($variant, 2, $token)->assertUnprocessable()->assertJsonPath('message', 'Only 3 left in stock.');

        $plenty = $this->variant(stock: 50);
        $this->addAsGuest($plenty, 6, $token)->assertUnprocessable()->assertJsonPath('message', 'You can buy at most 5 of this item.');

        $none = $this->variant(stock: 0);
        $this->addAsGuest($none, 1, $token)->assertUnprocessable()->assertJsonPath('message', 'This item is out of stock.');
    }

    public function test_items_that_are_not_for_sale_cannot_be_added(): void
    {
        $draft = Product::factory()->withVariant()->create()->variants()->sole();
        $inactive = $this->variant();
        $inactive->update(['is_active' => false]);

        $this->addAsGuest($draft, 1)->assertUnprocessable()->assertJsonPath('message', 'This item is not available.');
        $this->addAsGuest($inactive, 1)->assertUnprocessable();
        $this->postJson('/api/v1/cart/items', ['variant_id' => fake()->uuid(), 'quantity' => 1])->assertUnprocessable();
    }

    public function test_update_and_remove_lines(): void
    {
        $a = $this->variant('100.00');
        $b = $this->variant('200.00');
        $token = $this->addAsGuest($a, 1)->json('data.cart_token');
        $this->addAsGuest($b, 1, $token);
        $client = $this->withHeaders(['X-Cart-Token' => $token]);

        $client->putJson("/api/v1/cart/items/{$a->uuid}", ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('data.subtotal', '600.00');

        $client->putJson("/api/v1/cart/items/{$a->uuid}", ['quantity' => 0])
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $client->deleteJson("/api/v1/cart/items/{$b->uuid}")
            ->assertOk()
            ->assertJsonCount(0, 'data.items')
            ->assertJsonPath('data.subtotal', '0.00');
    }

    public function test_lines_that_stop_being_sellable_are_flagged_and_left_out_of_the_subtotal(): void
    {
        $gone = $this->variant('100.00');
        $short = $this->variant('200.00', stock: 4);
        $token = $this->addAsGuest($gone, 1)->json('data.cart_token');
        $this->addAsGuest($short, 4, $token);

        $gone->product->update(['status' => 'draft']);
        app(StockService::class)->adjust($short, -2, AdjustmentReason::Damaged);

        $this->withHeaders(['X-Cart-Token' => $token])->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.problem', 'unavailable')
            ->assertJsonPath('data.items.1.problem', 'insufficient_stock')
            ->assertJsonPath('data.items.1.max_quantity', 2)
            ->assertJsonPath('data.subtotal', '0.00')
            ->assertJsonPath('data.has_problems', true);
    }

    public function test_an_unknown_or_expired_guest_token_starts_a_new_cart(): void
    {
        $variant = $this->variant();
        $token = $this->addAsGuest($variant, 1)->json('data.cart_token');

        $this->withHeaders(['X-Cart-Token' => 'not-a-real-token'])->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.id', null)
            ->assertJsonCount(0, 'data.items');

        $this->travel(31)->days();
        $this->withHeaders(['X-Cart-Token' => $token])->getJson('/api/v1/cart')->assertJsonCount(0, 'data.items');

        $this->artisan('model:prune', ['--model' => [Cart::class]])->assertExitCode(0);
        $this->assertSame(0, Cart::query()->count());
    }

    public function test_a_shopper_cart_follows_the_account(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $variant = $this->variant('100.00');

        $this->actingAsShopperToken($shopper)
            ->postJson('/api/v1/cart/items', ['variant_id' => $variant->uuid, 'quantity' => 2])
            ->assertCreated()
            ->assertJsonMissingPath('data.cart_token');

        $this->actingAsShopperToken($shopper)->getJson('/api/v1/cart')->assertJsonPath('data.subtotal', '200.00');
        $this->assertSame($shopper->id, Cart::query()->sole()->shopper_account_id);

        // Another shopper does not see it.
        $this->actingAsShopperToken(ShopperAccount::factory()->create())->getJson('/api/v1/cart')
            ->assertJsonCount(0, 'data.items');
    }

    public function test_a_guest_cart_merges_into_the_shopper_cart_on_login(): void
    {
        $shopper = ShopperAccount::factory()->create(['email' => 'asha@example.com', 'password' => 'secret-pass-123']);
        $shared = $this->variant('100.00');
        $guestOnly = $this->variant('50.00');

        $this->actingAsShopperToken($shopper)->postJson('/api/v1/cart/items', ['variant_id' => $shared->uuid, 'quantity' => 3]);
        $this->app['auth']->forgetGuards();

        $token = $this->addAsGuest($shared, 4)->json('data.cart_token');
        $this->addAsGuest($guestOnly, 1, $token);

        $this->withHeaders(['X-Cart-Token' => $token])->postJson('/api/v1/login', [
            'email' => 'asha@example.com', 'password' => 'secret-pass-123', 'device_name' => 'pixel',
        ])->assertOk();

        $cart = Cart::query()->sole();
        $this->assertSame($shopper->id, $cart->shopper_account_id);
        // 3 + 4 capped at 5 per line.
        $this->assertSame([5, 1], $cart->items->pluck('quantity')->all());
    }

    public function test_a_guest_cart_becomes_the_new_accounts_cart_on_registration(): void
    {
        $variant = $this->variant();
        $token = $this->addAsGuest($variant, 2)->json('data.cart_token');

        $this->withHeaders(['X-Cart-Token' => $token])->postJson('/api/v1/register', [
            'name' => 'Asha', 'email' => 'new@example.com', 'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123', 'device_name' => 'pixel',
        ])->assertCreated();

        $cart = Cart::query()->sole();
        $this->assertSame(ShopperAccount::query()->sole()->id, $cart->shopper_account_id);
        $this->assertNull($cart->guest_token_hash);
        $this->assertNull($cart->expires_at);
    }

    public function test_merge_endpoint_needs_a_shopper(): void
    {
        $this->postJson('/api/v1/cart/merge')->assertUnauthorized();

        $shopper = ShopperAccount::factory()->create();
        $token = $this->addAsGuest($this->variant(), 1)->json('data.cart_token');

        $this->actingAsShopperToken($shopper)->withHeaders(['X-Cart-Token' => $token])
            ->postJson('/api/v1/cart/merge')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');
    }

    public function test_staff_tokens_and_bad_tokens_are_refused(): void
    {
        $this->actingAsStaffToken(User::factory()->create())->getJson('/api/v1/cart')->assertForbidden();
        $this->app['auth']->forgetGuards();

        $this->withToken('1|not-valid')->getJson('/api/v1/cart')->assertUnauthorized();
    }
}
