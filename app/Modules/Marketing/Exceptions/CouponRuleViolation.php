<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * A coupon cannot be used (expired, limit reached, order too small, ...).
 */
class CouponRuleViolation extends BusinessRuleViolation
{
}
