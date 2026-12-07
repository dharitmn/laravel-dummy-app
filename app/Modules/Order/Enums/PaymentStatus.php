<?php

declare(strict_types=1);

namespace App\Modules\Order\Enums;

/**
 * Money side of an order. Cash on delivery stays pending until delivery is recorded.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Voided = 'voided';
}
