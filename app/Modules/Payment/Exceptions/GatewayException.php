<?php

declare(strict_types=1);

namespace App\Modules\Payment\Exceptions;

use RuntimeException;

/**
 * The gateway could not be reached or refused a call. The message is for logs, not shoppers.
 */
class GatewayException extends RuntimeException
{
}
