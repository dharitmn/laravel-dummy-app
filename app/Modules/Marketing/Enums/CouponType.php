<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Enums;

enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
