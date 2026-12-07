<?php

declare(strict_types=1);

namespace App\Modules\Order\Enums;

enum FulfilmentStatus: string
{
    case Unfulfilled = 'unfulfilled';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';
}
