<?php

namespace Database\Factories;

use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    public function definition(): array
    {
        return [
            'name' => fake()->city().' warehouse',
            'code' => strtoupper(fake()->unique()->bothify('WH-###')),
            'state_code' => null,
            'is_default' => false,
            'is_active' => true,
        ];
    }
}
