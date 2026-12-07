<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * A stock rule refused the change (for example stock would go below zero, or below the
 * quantity reserved for pending orders).
 */
class InventoryRuleViolation extends BusinessRuleViolation
{
}
