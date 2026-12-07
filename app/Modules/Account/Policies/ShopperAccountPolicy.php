<?php

declare(strict_types=1);

namespace App\Modules\Account\Policies;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;

/**
 * Staff look shoppers up (shoppers.view). The screens are read-only; shoppers manage
 * their own profile through the shopper API.
 */
class ShopperAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('shoppers.view');
    }

    public function view(User $user, ShopperAccount $shopper): bool
    {
        return $user->can('shoppers.view');
    }
}
