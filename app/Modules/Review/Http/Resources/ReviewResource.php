<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Resources;

use App\Modules\Review\Models\ProductReview;
use App\Modules\Review\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A review as shoppers see it. The reviewer is shown as first name and last initial.
 * The status fields are added only for the shopper's own review.
 *
 * @mixin ProductReview
 */
class ReviewResource extends JsonResource
{
    private bool $own = false;

    public static function own(ProductReview $review): self
    {
        $resource = new self($review);
        $resource->own = true;

        return $resource;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'rating' => $this->rating,
            'title' => $this->title,
            'body' => $this->body,
            'author' => ReviewService::displayName($this->shopper?->name),
            'verified_purchase' => true,
            'created_at' => $this->created_at?->toIso8601String(),
            ...($this->own ? ['status' => $this->status->value, 'status_label' => $this->status->label()] : []),
        ];
    }
}
