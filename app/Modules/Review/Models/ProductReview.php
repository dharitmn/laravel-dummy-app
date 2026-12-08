<?php

declare(strict_types=1);

namespace App\Modules\Review\Models;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Review\Enums\ReviewStatus;
use App\Modules\Shared\Concerns\HasUuid;
use Database\Factories\ProductReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A verified purchaser's review of a product (decision D11). Created "pending"; staff
 * approve or reject it through ReviewService.
 */
#[Fillable([
    'product_id', 'shopper_account_id', 'order_item_id', 'rating', 'title', 'body',
    'status', 'moderated_by', 'moderated_at', 'moderation_note',
])]
class ProductReview extends Model
{
    /** @use HasFactory<ProductReviewFactory> */
    use HasFactory, HasUuid, LogsActivity;

    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
            'moderated_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ProductReviewFactory
    {
        return ProductReviewFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'moderation_note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('reviews');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function shopper(): BelongsTo
    {
        return $this->belongsTo(ShopperAccount::class, 'shopper_account_id')->withTrashed();
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Approved->value);
    }
}
