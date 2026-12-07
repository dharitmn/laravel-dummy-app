<?php

declare(strict_types=1);

namespace App\Modules\Cart\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * A cart rule refused the change (for example the item is not for sale or not in stock).
 */
class CartRuleViolation extends BusinessRuleViolation
{
}
