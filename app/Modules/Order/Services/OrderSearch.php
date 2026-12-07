<?php

declare(strict_types=1);

namespace App\Modules\Order\Services;

use App\Modules\Order\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * The staff order list query, shared by the admin orders table and the staff API.
 */
class OrderSearch
{
    /**
     * @param  array{status?: ?string, payment_status?: ?string, payment_method?: ?string, search?: ?string}  $filters
     * @return Builder<Order>
     */
    public function query(array $filters): Builder
    {
        return Order::query()
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn (Builder $query, string $status) => $query->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn (Builder $query, string $method) => $method === 'cod'
                ? $query->where('payment_method', 'cod')
                : $query->where('payment_method', '!=', 'cod'))
            ->when($filters['search'] ?? null, function (Builder $query, string $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('number', 'like', $like)
                    ->orWhereHas('shopper', fn (Builder $query) => $query->where('email', 'like', $like)->orWhere('name', 'like', $like)->orWhere('phone', 'like', $like)));
            })
            ->latest('placed_at')
            ->latest('id');
    }
}
