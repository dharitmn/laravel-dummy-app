<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\HsnCode;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.5 and decision D7: catalog permissions, granted additively.
 */
class CatalogPermissionsTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_product_manager_runs_the_catalog_but_only_views_hsn_codes(): void
    {
        $manager = $this->productManager();

        foreach (['products', 'categories', 'brands', 'attributes'] as $resource) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                $this->assertTrue($manager->can("{$resource}.{$action}"), "{$resource}.{$action}");
            }
        }

        $this->assertTrue($manager->can('products.publish'));
        $this->assertTrue($manager->can('hsn_codes.view'));
        $this->assertFalse($manager->can('hsn_codes.create'));
        $this->assertFalse($manager->can('hsn_codes.update'));
    }

    public function test_product_manager_can_open_every_catalog_screen(): void
    {
        $this->actingAs($this->productManager());

        foreach (['products', 'categories', 'brands', 'attributes', 'hsn-codes'] as $screen) {
            $this->get("/catalog/{$screen}")->assertOk();
        }

        $this->get('/catalog/products/create')->assertOk();
        $this->get('/catalog/hsn-codes/create')->assertForbidden();
        $this->post('/catalog/hsn-codes', ['code' => '6109', 'description' => 'T-shirts', 'gst_rate' => '5'])->assertForbidden();
        $this->assertSame(0, HsnCode::query()->count());
    }

    public function test_crm_staff_cannot_reach_the_catalog(): void
    {
        $this->actingAs($this->staff());

        foreach (['products', 'categories', 'brands', 'attributes', 'hsn-codes'] as $screen) {
            $this->get("/catalog/{$screen}")->assertForbidden();
        }
    }

    public function test_the_sidebar_shows_the_catalog_group_only_to_catalog_users(): void
    {
        $this->actingAs($this->productManager())->get('/catalog/products')
            ->assertSee('Catalog')->assertSee('HSN codes')->assertDontSee('>CRM<', false);

        $this->actingAs($this->staff())->get('/dashboard')
            ->assertDontSee('HSN codes')->assertSee('Customers');
    }

    public function test_the_phase_2_migration_only_adds_permissions(): void
    {
        $this->seedRoles();

        // Edits made in the roles screen before the migration runs.
        Role::findByName('product-manager', 'web')->givePermissionTo('customers.view');
        Role::findByName('manager', 'web')->revokePermissionTo('customers.delete');
        Role::findByName('product-manager', 'web')->revokePermissionTo('products.delete');

        $migration = require database_path('migrations/2026_12_07_200005_grant_catalog_permissions.php');
        $migration->up();

        $productManager = Role::findByName('product-manager', 'web');
        $this->assertTrue($productManager->hasPermissionTo('customers.view'), 'an added permission was removed');
        $this->assertTrue($productManager->hasPermissionTo('products.delete'), 'the phase grant was not applied');
        $this->assertFalse(Role::findByName('manager', 'web')->hasPermissionTo('customers.delete'), 'an unrelated role was reset');
    }

    public function test_the_seeder_never_revokes_permissions(): void
    {
        $this->seedRoles();
        Role::findByName('staff', 'web')->givePermissionTo('products.view');

        (new RolePermissionSeeder)->run();

        $this->assertTrue(Role::findByName('staff', 'web')->hasPermissionTo('products.view'));
    }
}
