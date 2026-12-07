<?php

declare(strict_types=1);

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\Support\GatewayOrder;
use App\Modules\Payment\Support\GatewayPayment;
use App\Modules\Payment\Support\GatewayRefund;
use App\Modules\Payment\Support\WebhookEvent;

/**
 * An online payment gateway (decision A6). Drivers: fake (tests, local development) and
 * razorpay; stripe can be added later behind the same contract (D3). Money in paise.
 */
interface PaymentGateway
{
    public function name(): string;

    /** Public key the checkout widget needs. Never the secret. */
    public function publicKey(): ?string;

    /**
     * @param  array<string, string>  $notes
     */
    public function createOrder(int $amount, string $currency, string $receipt, array $notes = []): GatewayOrder;

    /** Checks the signature the checkout widget returns, on the server. */
    public function verifyCheckoutSignature(string $gatewayOrderId, string $paymentId, string $signature): bool;

    /** Checks a webhook's signature against the raw request body. */
    public function verifyWebhookSignature(string $rawBody, string $signature): bool;

    public function fetchPayment(string $paymentId): GatewayPayment;

    /**
     * Every payment attempt made against a gateway order.
     *
     * @return list<GatewayPayment>
     */
    public function paymentsForOrder(string $gatewayOrderId): array;

    /**
     * @param  array<string, string>  $notes
     */
    public function refund(string $paymentId, int $amount, string $idempotencyKey, array $notes = []): GatewayRefund;

    /**
     * Reads a webhook payload whose signature was already verified. $eventId is the
     * delivery's event id header when the gateway sends one.
     *
     * @param  array<string, mixed>  $payload
     */
    public function parseWebhook(array $payload, ?string $eventId): WebhookEvent;
}
