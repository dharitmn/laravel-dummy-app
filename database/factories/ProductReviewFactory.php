<?php

namespace Database\Factories;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Enums\ReviewStatus;
use App\Modules\Review\Models\ProductReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductReview>
 */
class ProductReviewFactory extends Factory
{
    protected $model = ProductReview::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->published()->withVariant(),
            'shopper_account_id' => ShopperAccount::factory(),
            'rating' => fake()->numberBetween(1, 5),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'status' => ReviewStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => ReviewStatus::Approved, 'moderated_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => ReviewStatus::Rejected, 'moderated_at' => now()]);
    }
}
