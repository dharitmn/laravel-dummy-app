<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only record of status changes.
 */
#[Fillable(['order_id', 'from_status', 'to_status', 'actor', 'user_id', 'note', 'created_at'])]
class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    public const ACTOR_SHOPPER = 'shopper';

    public const ACTOR_STAFF = 'staff';

    public const ACTOR_SYSTEM = 'system';

    public const ACTOR_GATEWAY = 'gateway';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
