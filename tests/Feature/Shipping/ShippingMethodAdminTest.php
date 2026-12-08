<?php

namespace Tests\Feature\Shipping;

use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 4 task 4.4: shipping methods are edited in the admin, never in code (D6).
 */
class ShippingMethodAdminTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Express Delivery',
            'rate' => '99.00',
            'free_over_amount' => '',
            'driver' => 'flat',
            'is_cod_available' => '1',
            'is_active' => '1',
            'position' => '1',
        ], $overrides);
    }

    public function test_an_admin_can_create_edit_and_delete_a_shipping_method(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/shipping-methods')->assertOk();
        $this->actingAs($admin)->post('/admin/shipping-methods', $this->payload())->assertRedirect('/admin/shipping-methods');

        $method = ShippingMethod::query()->sole();
        $this->assertSame('express_delivery', $method->code);
        $this->assertSame('99.00', $method->rate);
        $this->assertNull($method->free_over_amount);

        $this->actingAs($admin)->put("/admin/shipping-methods/{$method->id}", $this->payload(['rate' => '120.50', 'code' => 'express']))
            ->assertRedirect('/admin/shipping-methods');
        $this->assertSame('120.50', $method->fresh()->rate);

        $this->actingAs($admin)->delete("/admin/shipping-methods/{$method->id}")->assertRedirect('/admin/shipping-methods');
        $this->assertSoftDeleted($method);
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/shipping-methods', $this->payload(['rate' => '-1', 'driver' => 'teleport']))
            ->assertSessionHasErrors(['rate', 'driver']);
    }

    public function test_order_managers_see_but_cannot_change_shipping_methods(): void
    {
        $this->seedRoles();
        $manager = \App\Models\User::factory()->create()->syncRoles('order-manager');
        $method = ShippingMethod::query()->create(['name' => 'Standard', 'code' => 'standard', 'rate' => '50.00']);

        $this->actingAs($manager)->get('/admin/shipping-methods')->assertOk()->assertDontSee('New shipping method');
        $this->actingAs($manager)->post('/admin/shipping-methods', $this->payload())->assertForbidden();
        $this->actingAs($manager)->delete("/admin/shipping-methods/{$method->id}")->assertForbidden();
    }

    public function test_staff_without_permission_cannot_see_the_screen(): void
    {
        $this->actingAs($this->staff())->get('/admin/shipping-methods')->assertForbidden();
    }

    public function test_commerce_permissions_are_granted_as_documented(): void
    {
        $this->seedRoles();

        // Phase 5 adds shoppers.view to both roles (decision A20); Phase 6 adds reviews.view
        // to support (decision A21).
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'shipping_methods.view', 'orders.view', 'orders.update', 'orders.cancel', 'refunds.create', 'shoppers.view'],
            Role::findByName('order-manager')->permissions->pluck('name')->all(),
        );
        $this->assertEqualsCanonicalizing(['dashboard.view', 'orders.view', 'shoppers.view', 'reviews.view'], Role::findByName('support')->permissions->pluck('name')->all());
    }
}
