<?php

declare(strict_types=1);

namespace App\Modules\Order\Services;

use App\Models\User;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderStatusHistory;

/**
 * Writes the order status history. Callers change the order and call this in the same
 * transaction.
 */
class OrderHistory
{
    public function record(Order $order, ?OrderStatus $from, OrderStatus $to, string $actor, ?User $user = null, ?string $note = null): OrderStatusHistory
    {
        return OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'actor' => $actor,
            'user_id' => $user?->id,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
