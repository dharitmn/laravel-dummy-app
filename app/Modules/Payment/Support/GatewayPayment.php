<?php

declare(strict_types=1);

namespace App\Modules\Payment\Support;

/**
 * A payment as the gateway reports it. status: created, authorized, captured, refunded,
 * failed (Razorpay's values).
 */
final class GatewayPayment
{
    public const CAPTURED = 'captured';

    public const AUTHORIZED = 'authorized';

    public const FAILED = 'failed';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $orderId,
        public readonly int $amount,
        public readonly string $currency,
        public readonly string $status,
        public readonly ?string $method = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorDescription = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * Captured, or refunded afterwards (a refunded payment was captured first).
     */
    public function wasCaptured(): bool
    {
        return in_array($this->status, [self::CAPTURED, 'refunded'], true);
    }
}
