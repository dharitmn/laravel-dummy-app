<?php

namespace Database\Seeders;

use App\Modules\RolePermission\Enums\StaffRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Single source of truth for staff permissions. Policies and menus check these exact
 * names.
 *
 * Grants are additive (decision D7): the seeder only ever adds permissions to roles and
 * never removes any, so permissions an admin changed in the roles screen survive later
 * migrations. Each e-commerce phase adds a pair of constants (its permissions and which
 * roles get them) and one migration that calls grant() with only that pair.
 */
class RolePermissionSeeder extends Seeder
{
    /** Pre-e-commerce resources (CRM portal). */
    public const CORE_PERMISSIONS = [
        'dashboard' => ['view'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
        'customers' => ['view', 'create', 'update', 'delete'],
        'projects' => ['view', 'create', 'update', 'delete'],
        'settings' => ['view', 'update'],
        'activity' => ['view'],
    ];

    public const CORE_ROLE_PERMISSIONS = [
        'manager' => [
            'dashboard.view',
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
            'projects.view', 'projects.create', 'projects.update', 'projects.delete',
            'activity.view',
        ],
        'staff' => [
            'dashboard.view',
            'customers.view',
            'projects.view', 'projects.update',
        ],
        'product-manager' => ['dashboard.view'],
        'inventory-manager' => ['dashboard.view'],
        'order-manager' => ['dashboard.view'],
        'support' => ['dashboard.view'],
        'marketing' => ['dashboard.view'],
    ];

    /** Phase 2: catalog. */
    public const CATALOG_PERMISSIONS = [
        'hsn_codes' => ['view', 'create', 'update', 'delete'],
        'categories' => ['view', 'create', 'update', 'delete'],
        'brands' => ['view', 'create', 'update', 'delete'],
        'attributes' => ['view', 'create', 'update', 'delete'],
        'products' => ['view', 'create', 'update', 'delete', 'publish'],
    ];

    /**
     * Product managers run the catalog. They can see HSN codes and assign them to
     * products, but GST rates are a tax decision, so editing HSN codes stays with
     * admins (decision A13).
     */
    public const CATALOG_ROLE_PERMISSIONS = [
        'product-manager' => [
            'hsn_codes.view',
            'categories.view', 'categories.create', 'categories.update', 'categories.delete',
            'brands.view', 'brands.create', 'brands.update', 'brands.delete',
            'attributes.view', 'attributes.create', 'attributes.update', 'attributes.delete',
            'products.view', 'products.create', 'products.update', 'products.delete', 'products.publish',
        ],
    ];

    /** Phase 3: inventory. */
    public const INVENTORY_PERMISSIONS = [
        'inventory' => ['view', 'adjust'],
    ];

    /**
     * Inventory managers keep stock counts right. Product managers see stock levels next
     * to the variants they manage, but do not change them (decision A15).
     */
    public const INVENTORY_ROLE_PERMISSIONS = [
        'inventory-manager' => ['inventory.view', 'inventory.adjust'],
        'product-manager' => ['inventory.view'],
    ];

    /** Phase 4: commerce engine. */
    public const COMMERCE_PERMISSIONS = [
        'shipping_methods' => ['view', 'create', 'update', 'delete'],
        'orders' => ['view', 'update', 'cancel'],
        'refunds' => ['create'],
    ];

    /**
     * Order managers run fulfilment and may refund; shipping charges are a pricing
     * decision, so they only see shipping methods. Support can look orders up
     * (decision A16).
     */
    public const COMMERCE_ROLE_PERMISSIONS = [
        'order-manager' => ['shipping_methods.view', 'orders.view', 'orders.update', 'orders.cancel', 'refunds.create'],
        'support' => ['orders.view'],
    ];

    /** Phase 5: admin sales operations (shoppers, coupons, banners, reports). */
    public const SALES_ADMIN_PERMISSIONS = [
        'shoppers' => ['view'],
        'coupons' => ['view', 'create', 'update', 'delete'],
        'banners' => ['view', 'create', 'update', 'delete'],
        'reports' => ['view'],
    ];

    /**
     * Order staff look shoppers up; marketing runs coupons and banners. Sales and GST
     * reports stay with admins (decision A20).
     */
    public const SALES_ADMIN_ROLE_PERMISSIONS = [
        'order-manager' => ['shoppers.view'],
        'support' => ['shoppers.view'],
        'marketing' => ['coupons.view', 'coupons.create', 'coupons.update', 'coupons.delete', 'banners.view', 'banners.create', 'banners.update', 'banners.delete'],
    ];

    /** Phase 6: product reviews, published after staff approval (decision D11). */
    public const REVIEW_PERMISSIONS = [
        'reviews' => ['view', 'moderate'],
    ];

    /** Marketing moderates reviews; support can read them to help shoppers (A21). */
    public const REVIEW_ROLE_PERMISSIONS = [
        'marketing' => ['reviews.view', 'reviews.moderate'],
        'support' => ['reviews.view'],
    ];

    public function run(): void
    {
        $this->grant(self::CORE_PERMISSIONS, self::CORE_ROLE_PERMISSIONS);
        $this->grant(self::CATALOG_PERMISSIONS, self::CATALOG_ROLE_PERMISSIONS);
        $this->grant(self::INVENTORY_PERMISSIONS, self::INVENTORY_ROLE_PERMISSIONS);
        $this->grant(self::COMMERCE_PERMISSIONS, self::COMMERCE_ROLE_PERMISSIONS);
        $this->grant(self::SALES_ADMIN_PERMISSIONS, self::SALES_ADMIN_ROLE_PERMISSIONS);
        $this->grant(self::REVIEW_PERMISSIONS, self::REVIEW_ROLE_PERMISSIONS);
    }

    /**
     * Create the given permissions, give all of them to super-admin and admin, and give
     * each listed role its share. Additive and idempotent: nothing is ever revoked.
     *
     * @param  array<string, list<string>>  $permissions  resource => actions
     * @param  array<string, list<string>>  $rolePermissions  role => permission names
     */
    public function grant(array $permissions, array $rolePermissions): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = [];

        foreach ($permissions as $resource => $actions) {
            foreach ($actions as $action) {
                $names[] = "{$resource}.{$action}";
                Permission::findOrCreate("{$resource}.{$action}");
            }
        }

        // Super-admin and admin hold every permission. Super-admin is additionally the
        // only role that may grant super-admin or manage super-admin users (A10).
        Role::findOrCreate(StaffRole::SuperAdmin->value)->givePermissionTo($names);
        Role::findOrCreate(StaffRole::Admin->value)->givePermissionTo($names);

        foreach ($rolePermissions as $role => $granted) {
            Role::findOrCreate($role)->givePermissionTo($granted);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
