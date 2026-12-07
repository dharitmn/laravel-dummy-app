<?php

declare(strict_types=1);

namespace App\Modules\Order\Policies;

use App\Models\User;
use App\Modules\Order\Models\Order;

/**
 * Staff permissions from RolePermissionSeeder::COMMERCE_PERMISSIONS. Shoppers never reach
 * these checks: their routes look orders up by owner.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, Order $order): bool
    {
        return $user->can('orders.view');
    }

    public function update(User $user, Order $order): bool
    {
        return $user->can('orders.update');
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->can('orders.cancel');
    }

    public function refund(User $user, Order $order): bool
    {
        return $user->can('refunds.create');
    }
}
