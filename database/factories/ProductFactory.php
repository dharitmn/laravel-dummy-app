<?php

namespace Database\Factories;

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'brand_id' => null,
            'hsn_code_id' => HsnCode::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(12),
            'status' => ProductStatus::Draft,
            'is_featured' => false,
            'published_at' => null,
        ];
    }

    /** Adds the one variant every product must have. */
    public function withVariant(array $attributes = []): static
    {
        return $this->has(ProductVariant::factory()->state($attributes), 'variants');
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => ProductStatus::Published, 'published_at' => now()]);
    }
}
