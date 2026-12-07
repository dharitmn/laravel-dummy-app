<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Policies;

use App\Models\User;

/**
 * Stock screens and changes, by the permissions in
 * RolePermissionSeeder::INVENTORY_PERMISSIONS. Stock movements are covered by viewAny.
 */
class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function adjust(User $user): bool
    {
        return $user->can('inventory.adjust');
    }
}
