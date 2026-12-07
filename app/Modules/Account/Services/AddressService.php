<?php

declare(strict_types=1);

namespace App\Modules\Account\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use Illuminate\Support\Facades\DB;

/**
 * A shopper's address book. A shopper has at most one default shipping and one default
 * billing address; the first address becomes both.
 */
class AddressService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(ShopperAccount $shopper, array $data): ShopperAddress
    {
        return DB::transaction(function () use ($shopper, $data) {
            $first = ShopperAddress::query()->where('shopper_account_id', $shopper->id)->doesntExist();

            if ($first) {
                $data['is_default_shipping'] = true;
                $data['is_default_billing'] = true;
            }

            /** @var ShopperAddress $address */
            $address = ShopperAddress::query()->create([...$data, 'shopper_account_id' => $shopper->id]);
            $this->clearOtherDefaults($address);

            return $address;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ShopperAddress $address, array $data): ShopperAddress
    {
        return DB::transaction(function () use ($address, $data) {
            // A default moves only by making another address the default, so the shopper
            // always keeps one while they have any address.
            foreach (['is_default_shipping', 'is_default_billing'] as $flag) {
                if ($address->{$flag} && array_key_exists($flag, $data) && ! $data[$flag]) {
                    unset($data[$flag]);
                }
            }

            $address->update($data);
            $this->clearOtherDefaults($address);

            return $address;
        });
    }

    /**
     * Soft delete. If it was a default, the most recent remaining address takes over.
     */
    public function delete(ShopperAddress $address): void
    {
        DB::transaction(function () use ($address) {
            $address->delete();

            $next = ShopperAddress::query()
                ->where('shopper_account_id', $address->shopper_account_id)
                ->latest('id')
                ->first();

            if ($next === null) {
                return;
            }

            $next->update([
                'is_default_shipping' => $next->is_default_shipping || $address->is_default_shipping,
                'is_default_billing' => $next->is_default_billing || $address->is_default_billing,
            ]);
        });
    }

    private function clearOtherDefaults(ShopperAddress $address): void
    {
        foreach (['is_default_shipping', 'is_default_billing'] as $flag) {
            if ($address->{$flag}) {
                ShopperAddress::query()
                    ->where('shopper_account_id', $address->shopper_account_id)
                    ->whereKeyNot($address->id)
                    ->update([$flag => false]);
            }
        }
    }
}
