<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 3 task 3.3: stock levels, adjustment form, thresholds and movement history.
 */
class StockScreensTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->inventoryManager();
        $this->actingAs($this->manager);
    }

    private function variant(string $sku, string $product, int $stock = 0): ProductVariant
    {
        $variant = Product::factory()->published()->withVariant(['sku' => $sku])->create(['name' => $product])->variants()->sole();

        if ($stock > 0) {
            app(StockService::class)->adjust($variant, $stock, AdjustmentReason::Received);
        }

        return $variant;
    }

    public function test_stock_levels_list_every_variant_with_its_status(): void
    {
        $this->variant('MUG-01', 'Coffee mug', 20);
        $this->variant('CAP-01', 'Baseball cap', 3);
        $this->variant('TEE-01', 'Plain tee');

        $this->get('/admin/inventory')
            ->assertOk()
            ->assertSeeInOrder(['Baseball cap', 'Coffee mug', 'Plain tee'])
            ->assertSee('In stock')->assertSee('Low stock')->assertSee('Out of stock');
    }

    public function test_stock_levels_filter_by_status_and_search(): void
    {
        $this->variant('MUG-01', 'Coffee mug', 20);
        $this->variant('CAP-01', 'Baseball cap', 3);
        $this->variant('TEE-01', 'Plain tee');

        $this->get('/admin/inventory?status=low')->assertSee('Baseball cap')->assertDontSee('Coffee mug')->assertDontSee('Plain tee');
        $this->get('/admin/inventory?status=out')->assertSee('Plain tee')->assertDontSee('Baseball cap');
        $this->get('/admin/inventory?status=in_stock')->assertSee('Coffee mug')->assertDontSee('Plain tee');
        $this->get('/admin/inventory?q=CAP-0')->assertSee('Baseball cap')->assertDontSee('Coffee mug');
    }

    public function test_deleted_products_and_variants_are_not_listed(): void
    {
        $this->variant('MUG-01', 'Coffee mug', 2)->product->delete();
        $this->variant('CAP-01', 'Baseball cap')->delete();

        $this->get('/admin/inventory')->assertDontSee('Coffee mug')->assertDontSee('Baseball cap');
    }

    public function test_adding_removing_and_counting_stock_through_the_form(): void
    {
        $variant = $this->variant('MUG-01', 'Coffee mug');
        $url = "/admin/inventory/variants/{$variant->id}/adjustments";

        $this->post($url, ['mode' => 'add', 'quantity' => 12, 'reason' => 'received', 'note' => ' Invoice 7 '])
            ->assertRedirect("/admin/inventory/variants/{$variant->id}")
            ->assertSessionHas('success');
        $this->post($url, ['mode' => 'remove', 'quantity' => 2, 'reason' => 'damaged']);
        $this->post($url, ['mode' => 'count', 'quantity' => 9]);

        $this->assertSame(9, app(StockService::class)->find($variant)->on_hand);
        $movements = StockMovement::query()->orderBy('id')->get();
        $this->assertSame([12, -2, -1], $movements->pluck('quantity')->all());
        $this->assertSame('Invoice 7', $movements[0]->note);
        $this->assertSame(AdjustmentReason::StockCount, $movements[2]->reason);
        $this->assertSame([$this->manager->id], $movements->pluck('user_id')->unique()->values()->all());

        $this->get("/admin/inventory/variants/{$variant->id}")->assertOk()->assertSee('Invoice 7')->assertSee('Stock count');
    }

    public function test_the_form_validates_its_input(): void
    {
        $variant = $this->variant('MUG-01', 'Coffee mug');
        $url = "/admin/inventory/variants/{$variant->id}/adjustments";

        $this->post($url, ['mode' => 'add', 'quantity' => 0, 'reason' => 'received'])->assertSessionHasErrors('quantity');
        $this->post($url, ['mode' => 'add', 'quantity' => 1])->assertSessionHasErrors('reason');
        $this->post($url, ['mode' => 'add', 'quantity' => 1, 'reason' => 'other'])->assertSessionHasErrors('note');
        $this->post($url, ['mode' => 'add', 'quantity' => 1.5, 'reason' => 'received'])->assertSessionHasErrors('quantity');
        $this->post($url, ['mode' => 'move', 'quantity' => 1, 'reason' => 'received'])->assertSessionHasErrors('mode');
        $this->post($url, ['mode' => 'count', 'quantity' => -1])->assertSessionHasErrors('quantity');

        $this->assertSame(0, StockMovement::query()->count());
    }

    public function test_a_refused_change_goes_back_with_the_reason(): void
    {
        $variant = $this->variant('MUG-01', 'Coffee mug', 2);

        $this->from("/admin/inventory/variants/{$variant->id}")
            ->post("/admin/inventory/variants/{$variant->id}/adjustments", ['mode' => 'remove', 'quantity' => 5, 'reason' => 'lost'])
            ->assertRedirect("/admin/inventory/variants/{$variant->id}")
            ->assertSessionHas('error', 'Only 2 in stock for MUG-01; you cannot remove 5.');

        $this->assertSame(2, app(StockService::class)->find($variant)->on_hand);
    }

    public function test_setting_and_clearing_a_variant_threshold(): void
    {
        $variant = $this->variant('MUG-01', 'Coffee mug', 8);
        $url = "/admin/inventory/variants/{$variant->id}/threshold";

        $this->put($url, ['low_stock_threshold' => 10])->assertSessionHas('success');
        $this->assertSame(10, app(StockService::class)->find($variant)->low_stock_threshold);
        $this->get('/admin/inventory?status=low')->assertSee('Coffee mug');

        $this->put($url, ['low_stock_threshold' => ''])->assertSessionHas('success');
        $this->assertNull(app(StockService::class)->find($variant)->low_stock_threshold);
        $this->get('/admin/inventory?status=low')->assertDontSee('Coffee mug');

        $this->put($url, ['low_stock_threshold' => -1])->assertSessionHasErrors('low_stock_threshold');
    }

    public function test_movement_history_filters_by_type_variant_and_search(): void
    {
        $mug = $this->variant('MUG-01', 'Coffee mug', 5);
        $this->variant('CAP-01', 'Baseball cap', 7);

        $this->get('/admin/inventory/movements')->assertOk()->assertSee('Coffee mug')->assertSee('Baseball cap')->assertSee('+5');
        $this->get("/admin/inventory/movements?variant={$mug->id}")->assertSee('Coffee mug')->assertDontSee('Baseball cap');
        $this->get('/admin/inventory/movements?q=CAP')->assertSee('Baseball cap')->assertDontSee('Coffee mug');
        $this->get('/admin/inventory/movements?type=sale')->assertSee('No stock movements');
    }

    public function test_history_of_a_deleted_variant_stays_visible(): void
    {
        $mug = $this->variant('MUG-01', 'Coffee mug', 5);
        $mug->delete();

        $this->get('/admin/inventory/movements')->assertOk()->assertSee('Coffee mug')->assertSee('(deleted)');
        $this->get("/admin/inventory/variants/{$mug->id}")->assertNotFound();
    }

    public function test_the_dashboard_counts_low_and_out_of_stock_sellable_variants(): void
    {
        $this->variant('MUG-01', 'Coffee mug', 20);
        $this->variant('CAP-01', 'Baseball cap', 3);
        $this->variant('TEE-01', 'Plain tee');
        $this->variant('HAT-01', 'Sun hat');
        // A draft product is not counted: shoppers cannot buy it yet.
        Product::factory()->withVariant()->create();

        $response = $this->get('/admin/dashboard')->assertOk()->assertSee('Inventory');
        $this->assertSame(['low' => 1, 'out' => 2], $response->viewData('stock'));
    }

    public function test_the_dashboard_hides_stock_from_users_without_inventory_access(): void
    {
        $this->actingAs($this->staff())->get('/admin/dashboard')->assertOk()->assertViewHas('stock', null);
    }

    public function test_the_store_threshold_is_editable_in_settings(): void
    {
        $this->actingAs($this->admin());

        $this->put('/admin/settings', ['settings' => ['inventory.low_stock_threshold' => '-2']])
            ->assertSessionHasErrors('settings.inventory.low_stock_threshold');

        $this->put('/admin/settings', ['settings' => ['inventory.low_stock_threshold' => '12']])->assertSessionHasNoErrors();
        $this->assertSame(12, app(StockService::class)->defaultThreshold());
    }
}
