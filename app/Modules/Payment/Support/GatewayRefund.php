<?php

declare(strict_types=1);

namespace App\Modules\Payment\Support;

/**
 * status: pending, processed, failed.
 */
final class GatewayRefund
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $paymentId,
        public readonly int $amount,
        public readonly string $status,
        public readonly array $raw = [],
    ) {
    }
}
