<?php

declare(strict_types=1);

namespace App\Modules\Wishlist\Exceptions;

use App\Modules\Shared\Exceptions\BusinessRuleViolation;

/**
 * A wishlist rule refused the change (for example the product is not for sale).
 */
class WishlistRuleViolation extends BusinessRuleViolation
{
}
