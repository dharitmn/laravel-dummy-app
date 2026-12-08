<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 3 task 3.5 and decisions D7 and A15: inventory permissions, granted additively.
 */
class InventoryPermissionsTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_who_holds_which_inventory_permission(): void
    {
        $inventoryManager = $this->inventoryManager();
        $this->assertTrue($inventoryManager->can('inventory.view'));
        $this->assertTrue($inventoryManager->can('inventory.adjust'));
        $this->assertFalse($inventoryManager->can('products.update'));

        $productManager = $this->productManager();
        $this->assertTrue($productManager->can('inventory.view'));
        $this->assertFalse($productManager->can('inventory.adjust'));

        foreach (['admin', 'super-admin'] as $role) {
            $this->assertTrue(Role::findByName($role, 'web')->hasPermissionTo('inventory.adjust'), $role);
        }

        $staff = $this->staff();
        $this->assertFalse($staff->can('inventory.view'));
    }

    public function test_screen_access_follows_the_permissions(): void
    {
        $variant = Product::factory()->withVariant()->create()->variants()->sole();
        $adjust = ['mode' => 'add', 'quantity' => 3, 'reason' => 'received'];

        $this->actingAs($this->staff());
        $this->get('/admin/inventory')->assertForbidden();
        $this->get('/admin/inventory/movements')->assertForbidden();
        $this->get("/admin/inventory/variants/{$variant->id}")->assertForbidden();
        $this->post("/admin/inventory/variants/{$variant->id}/adjustments", $adjust)->assertForbidden();

        $this->actingAs($this->productManager());
        $this->get('/admin/inventory')->assertOk();
        $this->get('/admin/inventory/movements')->assertOk();
        $this->get("/admin/inventory/variants/{$variant->id}")->assertOk()->assertDontSee('Adjust stock');
        $this->post("/admin/inventory/variants/{$variant->id}/adjustments", $adjust)->assertForbidden();
        $this->put("/admin/inventory/variants/{$variant->id}/threshold", ['low_stock_threshold' => 3])->assertForbidden();
        $this->assertSame(0, StockMovement::query()->count());

        $this->actingAs($this->inventoryManager());
        $this->get("/admin/inventory/variants/{$variant->id}")->assertOk()->assertSee('Adjust stock');
        $this->post("/admin/inventory/variants/{$variant->id}/adjustments", $adjust)->assertRedirect();
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_inventory_managers_cannot_reach_the_catalog_or_crm(): void
    {
        $this->actingAs($this->inventoryManager());

        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/customers')->assertForbidden();
    }

    public function test_the_sidebar_shows_the_inventory_group_only_to_inventory_users(): void
    {
        $this->actingAs($this->inventoryManager())->get('/admin/inventory')
            ->assertSee('Stock levels')->assertSee('Stock movements')->assertDontSee('HSN codes');

        $this->actingAs($this->staff())->get('/admin/dashboard')->assertDontSee('Stock levels');
    }

    public function test_the_phase_3_migration_only_adds_permissions(): void
    {
        $this->seedRoles();

        // Edits made in the roles screen before the migration runs.
        Role::findByName('inventory-manager', 'web')->givePermissionTo('customers.view');
        Role::findByName('inventory-manager', 'web')->revokePermissionTo('inventory.adjust');
        Role::findByName('product-manager', 'web')->revokePermissionTo('products.delete');

        $migration = require database_path('migrations/2026_12_07_300005_grant_inventory_permissions.php');
        $migration->up();

        $inventoryManager = Role::findByName('inventory-manager', 'web');
        $this->assertTrue($inventoryManager->hasPermissionTo('customers.view'), 'an added permission was removed');
        $this->assertTrue($inventoryManager->hasPermissionTo('inventory.adjust'), 'the phase grant was not applied');
        $this->assertFalse(Role::findByName('product-manager', 'web')->hasPermissionTo('products.delete'), 'a Phase 2 permission was re-granted');
    }

    public function test_a_custom_role_with_products_but_not_inventory_sees_no_stock_column(): void
    {
        $this->seedRoles();
        $role = Role::findOrCreate('catalog-viewer', 'web')->givePermissionTo('products.view');
        $user = User::factory()->create()->assignRole($role);
        $product = Product::factory()->withVariant()->create();

        $this->actingAs($user)->get("/admin/products/{$product->id}/edit")
            ->assertOk()
            ->assertDontSee('/admin/inventory/variants/', false);

        $this->actingAs($this->productManager())->get("/admin/products/{$product->id}/edit")
            ->assertOk()
            ->assertSee('/admin/inventory/variants/'.$product->variants()->sole()->id, false);
    }
}
