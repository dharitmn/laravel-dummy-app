<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        $price = fake()->numberBetween(100, 5000);

        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'price' => number_format($price, 2, '.', ''),
            'mrp' => number_format($price * 1.2, 2, '.', ''),
            'weight_grams' => fake()->numberBetween(100, 2000),
            'position' => 0,
            'is_active' => true,
        ];
    }
}
