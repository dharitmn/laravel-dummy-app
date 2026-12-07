<?php

namespace Database\Factories;

use App\Modules\Marketing\Enums\CouponType;
use App\Modules\Marketing\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE##??')),
            'type' => CouponType::Percent,
            'value' => '10.00',
            'is_active' => true,
        ];
    }

    public function fixed(string $amount): static
    {
        return $this->state(fn () => ['type' => CouponType::Fixed, 'value' => $amount]);
    }
}
