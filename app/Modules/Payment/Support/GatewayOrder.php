<?php

declare(strict_types=1);

namespace App\Modules\Payment\Support;

/**
 * An order created at the gateway for an exact amount (paise).
 */
final class GatewayOrder
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly int $amount,
        public readonly string $currency,
        public readonly array $raw = [],
    ) {
    }
}
