<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['coupon_id', 'shopper_account_id', 'order_id', 'discount'])]
class CouponUsage extends Model
{
    protected function casts(): array
    {
        return [
            'discount' => 'decimal:2',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
