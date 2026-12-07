<?php

namespace Database\Factories;

use App\Modules\Marketing\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'image_path' => 'marketing/banners/'.fake()->uuid().'.jpg',
            'position' => 0,
            'is_active' => true,
        ];
    }
}
