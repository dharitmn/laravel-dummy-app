<?php

namespace Tests\Feature\RolePermission;

use App\Models\User;
use App\Modules\RolePermission\Enums\StaffRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 1 task 1.6: staff role skeleton and super-admin protections.
 */
class StaffRolesTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private function newUserPayload(array $roles): array
    {
        return [
            'name' => 'New Staff',
            'email' => 'new.staff@example.com',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'roles' => $roles,
        ];
    }

    public function test_every_staff_role_is_seeded(): void
    {
        $this->seedRoles();

        foreach (StaffRole::cases() as $role) {
            $this->assertTrue(Role::query()->where('name', $role->value)->exists(), "Missing role {$role->value}");
        }
    }

    public function test_super_admin_and_admin_hold_every_permission(): void
    {
        $this->seedRoles();
        $all = Permission::query()->count();

        $this->assertSame($all, Role::findByName('super-admin')->permissions()->count());
        $this->assertSame($all, Role::findByName('admin')->permissions()->count());
    }

    public function test_marketing_runs_coupons_banners_and_reviews_only(): void
    {
        $this->seedRoles();

        // product-manager gained the catalog permissions in Phase 2 (CatalogPermissionsTest),
        // inventory-manager the inventory permissions in Phase 3 (InventoryPermissionsTest),
        // order-manager and support the commerce permissions in Phase 4 (ShippingMethodAdminTest)
        // marketing the coupon and banner permissions in Phase 5 (decision A20) and review
        // moderation in Phase 6 (decision A21).
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'coupons.view', 'coupons.create', 'coupons.update', 'coupons.delete', 'banners.view', 'banners.create', 'banners.update', 'banners.delete', 'reviews.view', 'reviews.moderate'],
            Role::findByName('marketing')->permissions->pluck('name')->all(),
        );
    }

    public function test_an_admin_cannot_grant_the_super_admin_role(): void
    {
        $this->actingAsStaffToken($this->admin())
            ->postJson('/api/v1/admin/users', $this->newUserPayload(['super-admin']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('roles.0');
    }

    public function test_a_super_admin_can_grant_the_super_admin_role(): void
    {
        $this->actingAsStaffToken($this->superAdmin())
            ->postJson('/api/v1/admin/users', $this->newUserPayload(['super-admin']))
            ->assertCreated();

        $this->assertTrue(User::query()->where('email', 'new.staff@example.com')->sole()->hasRole('super-admin'));
    }

    public function test_an_admin_cannot_edit_or_delete_a_super_admin(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create()->syncRoles('super-admin');

        $this->actingAsStaffToken($admin)
            ->putJson("/api/v1/admin/users/{$target->id}", ['name' => 'Renamed', 'email' => $target->email])
            ->assertForbidden();

        $this->actingAsStaffToken($admin)
            ->deleteJson("/api/v1/admin/users/{$target->id}")
            ->assertForbidden();
    }

    public function test_protected_roles_cannot_be_edited_or_deleted(): void
    {
        $superAdmin = $this->superAdmin();

        foreach (['super-admin', 'admin'] as $name) {
            $role = Role::findByName($name, 'web');

            $this->actingAsStaffToken($superAdmin)
                ->putJson("/api/v1/admin/roles/{$role->id}", ['name' => $name, 'permissions' => []])
                ->assertForbidden();

            $this->actingAsStaffToken($superAdmin)
                ->deleteJson("/api/v1/admin/roles/{$role->id}")
                ->assertForbidden();
        }
    }

    public function test_the_user_form_offers_super_admin_only_to_super_admins(): void
    {
        $this->actingAs($this->admin())->get('/admin/users/create')
            ->assertOk()
            ->assertViewHas('roles', fn ($roles) => ! $roles->contains('super-admin'));

        $this->actingAs($this->superAdmin())->get('/admin/users/create')
            ->assertOk()
            ->assertViewHas('roles', fn ($roles) => $roles->contains('super-admin'));
    }

    public function test_the_console_command_grants_super_admin(): void
    {
        $this->seedRoles();
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('staff:grant-super-admin', ['email' => 'Owner@Example.com'])->assertExitCode(0);
        $this->assertTrue($user->fresh()->hasRole('super-admin'));

        $this->artisan('staff:grant-super-admin', ['email' => 'nobody@example.com'])->assertExitCode(1);
    }
}
