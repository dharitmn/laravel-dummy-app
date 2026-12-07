<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Policies;

use App\Models\User;
use App\Modules\Shipping\Models\ShippingMethod;

/**
 * Staff permissions from RolePermissionSeeder::COMMERCE_PERMISSIONS.
 */
class ShippingMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('shipping_methods.view');
    }

    public function create(User $user): bool
    {
        return $user->can('shipping_methods.create');
    }

    public function update(User $user, ShippingMethod $method): bool
    {
        return $user->can('shipping_methods.update');
    }

    public function delete(User $user, ShippingMethod $method): bool
    {
        return $user->can('shipping_methods.delete');
    }
}
