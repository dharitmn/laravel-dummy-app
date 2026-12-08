<?php

declare(strict_types=1);

namespace App\Modules\Review\Policies;

use App\Models\User;
use App\Modules\Review\Models\ProductReview;

/**
 * Staff moderation of product reviews (decision D11). Shoppers never moderate.
 */
class ProductReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('reviews.view');
    }

    public function moderate(User $user, ProductReview $review): bool
    {
        return $user->can('reviews.moderate');
    }
}
