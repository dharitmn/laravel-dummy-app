<?php

declare(strict_types=1);

namespace App\Modules\Review\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * A review rule refused the action (for example the shopper has not received the product).
 */
class ReviewRuleViolation extends BusinessRuleViolation
{
}
