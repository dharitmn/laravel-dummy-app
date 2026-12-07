<?php

declare(strict_types=1);

namespace App\Modules\Payment\Support;

/**
 * A verified webhook, reduced to what the payment service acts on.
 */
final class WebhookEvent
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly ?GatewayPayment $payment = null,
        public readonly ?GatewayRefund $refund = null,
    ) {
    }
}
