<?php

namespace Database\Factories;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopperAddress>
 */
class ShopperAddressFactory extends Factory
{
    protected $model = ShopperAddress::class;

    public function definition(): array
    {
        return [
            'shopper_account_id' => ShopperAccount::factory(),
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => '98'.fake()->numerify('########'),
            'line1' => fake()->buildingNumber().' '.fake()->streetName(),
            'line2' => null,
            'landmark' => null,
            'city' => 'Ahmedabad',
            'state_code' => '24',
            'postal_code' => '380001',
            'country' => 'IN',
            'gstin' => null,
            'is_default_shipping' => false,
            'is_default_billing' => false,
        ];
    }

    public function inState(string $stateCode): static
    {
        return $this->state(fn () => ['state_code' => $stateCode]);
    }
}
