<?php

declare(strict_types=1);

namespace App\Modules\RolePermission\Enums;

/**
 * Staff role names (Spatie roles on App\Models\User, guard "web").
 * Shoppers never have roles (decision D2).
 */
enum StaffRole: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case Manager = 'manager';
    case Staff = 'staff';
    case ProductManager = 'product-manager';
    case InventoryManager = 'inventory-manager';
    case OrderManager = 'order-manager';
    case Support = 'support';
    case Marketing = 'marketing';

    /**
     * Roles that cannot be edited or deleted through the admin UI or API.
     */
    public function isProtected(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }

    public static function isProtectedName(string $name): bool
    {
        return self::tryFrom($name)?->isProtected() ?? false;
    }
}
