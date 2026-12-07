<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * Checkout refused (empty cart, a line that cannot be bought, store not set up, ...).
 */
class CheckoutRuleViolation extends BusinessRuleViolation
{
}
