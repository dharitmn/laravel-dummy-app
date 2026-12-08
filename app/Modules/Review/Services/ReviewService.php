<?php

declare(strict_types=1);

namespace App\Modules\Review\Services;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Review\Enums\ReviewStatus;
use App\Modules\Review\Exceptions\ReviewRuleViolation;
use App\Modules\Review\Models\ProductReview;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Product reviews (decision D11), shared by the storefront website, the customer API and
 * the admin:
 * - a shopper may review a product once, and only with a delivered order containing it;
 * - new reviews wait for staff approval; only approved reviews are shown or counted.
 */
class ReviewService
{
    public const PER_PAGE = 10;

    /** Why a shopper can or cannot review a product (see eligibility()). */
    public const CAN_REVIEW = 'can_review';

    public const ALREADY_REVIEWED = 'already_reviewed';

    public const NOT_DELIVERED = 'not_delivered';

    /**
     * The shopper's own review of $product (any status), or null.
     */
    public function mine(ShopperAccount $shopper, Product $product): ?ProductReview
    {
        return ProductReview::query()
            ->where('product_id', $product->id)
            ->where('shopper_account_id', $shopper->id)
            ->first();
    }

    /**
     * The most recent delivered order line of $product for $shopper: the verified purchase.
     */
    public function deliveredItem(ShopperAccount $shopper, Product $product): ?OrderItem
    {
        return OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($query) => $query
                ->where('shopper_account_id', $shopper->id)
                ->where('status', OrderStatus::Delivered->value))
            ->latest('id')
            ->first();
    }

    /**
     * One of CAN_REVIEW, ALREADY_REVIEWED or NOT_DELIVERED.
     */
    public function eligibility(ShopperAccount $shopper, Product $product): string
    {
        return match (true) {
            $this->mine($shopper, $product) !== null => self::ALREADY_REVIEWED,
            $this->deliveredItem($shopper, $product) === null => self::NOT_DELIVERED,
            default => self::CAN_REVIEW,
        };
    }

    /**
     * @param  array{rating: int, title?: ?string, body?: ?string}  $data
     */
    public function submit(ShopperAccount $shopper, Product $product, array $data): ProductReview
    {
        if ($this->mine($shopper, $product) !== null) {
            throw new ReviewRuleViolation('You have already reviewed this product.');
        }

        $item = $this->deliveredItem($shopper, $product)
            ?? throw new ReviewRuleViolation('You can review a product once you have received it.');

        try {
            return ProductReview::query()->create([
                'product_id' => $product->id,
                'shopper_account_id' => $shopper->id,
                'order_item_id' => $item->id,
                'rating' => (int) $data['rating'],
                'title' => $data['title'] ?? null,
                'body' => $data['body'] ?? null,
                'status' => ReviewStatus::Pending,
            ]);
        } catch (UniqueConstraintViolationException) {
            // A second submission raced the first one.
            throw new ReviewRuleViolation('You have already reviewed this product.');
        }
    }

    public function approve(ProductReview $review, User $staff, ?string $note = null): ProductReview
    {
        return $this->moderate($review, ReviewStatus::Approved, $staff, $note);
    }

    public function reject(ProductReview $review, User $staff, ?string $note = null): ProductReview
    {
        return $this->moderate($review, ReviewStatus::Rejected, $staff, $note);
    }

    /**
     * Approved reviews of a product, newest first.
     */
    public function published(Product $product, int $perPage = self::PER_PAGE, string $pageName = 'page'): LengthAwarePaginator
    {
        return ProductReview::query()
            ->approved()
            ->where('product_id', $product->id)
            ->with('shopper:id,name')
            ->latest('id')
            ->paginate($perPage, pageName: $pageName);
    }

    /**
     * Average rating (one decimal) and number of approved reviews.
     *
     * @return array{average: ?float, count: int}
     */
    public function summary(Product $product): array
    {
        $row = ProductReview::query()->approved()->where('product_id', $product->id)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as rating_average')
            ->first();

        $count = (int) ($row->review_count ?? 0);

        return ['average' => $count > 0 ? round((float) $row->rating_average, 1) : null, 'count' => $count];
    }

    /**
     * A reviewer's public name: first name and the initial of the last name.
     */
    public static function displayName(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $first = $parts[0] ?? '';

        if ($first === '') {
            return 'Verified buyer';
        }

        $last = count($parts) > 1 ? ' '.mb_strtoupper(mb_substr((string) end($parts), 0, 1)).'.' : '';

        return $first.$last;
    }

    private function moderate(ProductReview $review, ReviewStatus $status, User $staff, ?string $note): ProductReview
    {
        return DB::transaction(function () use ($review, $status, $staff, $note) {
            $review->fill([
                'status' => $status,
                'moderated_by' => $staff->id,
                'moderated_at' => now(),
                'moderation_note' => $note,
            ])->save();

            return $review;
        });
    }
}
