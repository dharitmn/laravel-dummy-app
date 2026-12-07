<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * A catalog business rule refused the action (for example deleting a category that
 * still has products, or publishing a product without an active variant).
 */
class CatalogRuleViolation extends BusinessRuleViolation
{
}
