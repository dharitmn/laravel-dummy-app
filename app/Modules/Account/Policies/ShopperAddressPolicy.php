<?php

declare(strict_types=1);

namespace App\Modules\Account\Policies;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use Illuminate\Auth\Access\Response;

/**
 * Shoppers have no roles: an address is reachable only by its owner (decision D2).
 * Another shopper's address answers 404, so address ids cannot be probed.
 */
class ShopperAddressPolicy
{
    public function view(ShopperAccount $shopper, ShopperAddress $address): Response
    {
        return $this->owns($shopper, $address);
    }

    public function update(ShopperAccount $shopper, ShopperAddress $address): Response
    {
        return $this->owns($shopper, $address);
    }

    public function delete(ShopperAccount $shopper, ShopperAddress $address): Response
    {
        return $this->owns($shopper, $address);
    }

    private function owns(ShopperAccount $shopper, ShopperAddress $address): Response
    {
        return (int) $address->shopper_account_id === (int) $shopper->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
