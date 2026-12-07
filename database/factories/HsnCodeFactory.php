<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\HsnCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HsnCode>
 */
class HsnCodeFactory extends Factory
{
    protected $model = HsnCode::class;

    public function definition(): array
    {
        return [
            'code' => (string) fake()->unique()->numberBetween(10000000, 99999999),
            'description' => fake()->words(3, true),
            'gst_rate' => fake()->randomElement(['0.00', '5.00', '18.00']),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
