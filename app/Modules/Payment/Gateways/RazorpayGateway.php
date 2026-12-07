<?php

declare(strict_types=1);

namespace App\Modules\Payment\Gateways;

use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Exceptions\GatewayException;
use App\Modules\Payment\Support\GatewayOrder;
use App\Modules\Payment\Support\GatewayPayment;
use App\Modules\Payment\Support\GatewayRefund;
use App\Modules\Payment\Support\WebhookEvent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay REST API v1 (decision D3), checked against Razorpay's documentation in Phase 4:
 * - POST /orders {amount (paise, min 100), currency, receipt (max 40), notes}; payments
 *   are captured automatically (no payment_capture flag is sent).
 * - Checkout signature = HMAC-SHA256(order_id + "|" + payment_id, key_secret).
 * - Webhook signature (X-Razorpay-Signature) = HMAC-SHA256(raw body, webhook secret);
 *   event id in the x-razorpay-event-id header.
 * - POST /payments/{id}/refund {amount, speed: normal, notes} with X-Refund-Idempotency.
 */
class RazorpayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'razorpay';
    }

    public function publicKey(): ?string
    {
        return config('services.razorpay.key_id');
    }

    public function createOrder(int $amount, string $currency, string $receipt, array $notes = []): GatewayOrder
    {
        $body = $this->call(fn () => $this->http()->post('/orders', [
            'amount' => $amount,
            'currency' => $currency,
            'receipt' => substr($receipt, 0, 40),
            'notes' => array_slice($notes, 0, 15, true),
        ]));

        return new GatewayOrder((string) $body['id'], (int) $body['amount'], (string) $body['currency'], $body);
    }

    public function verifyCheckoutSignature(string $gatewayOrderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $gatewayOrderId.'|'.$paymentId, $this->secret('key_secret'));

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public function fetchPayment(string $paymentId): GatewayPayment
    {
        return $this->payment($this->call(fn () => $this->http()->get('/payments/'.rawurlencode($paymentId))));
    }

    public function paymentsForOrder(string $gatewayOrderId): array
    {
        $body = $this->call(fn () => $this->http()->get('/orders/'.rawurlencode($gatewayOrderId).'/payments'));

        return array_map(fn (array $item) => $this->payment($item), $body['items'] ?? []);
    }

    public function refund(string $paymentId, int $amount, string $idempotencyKey, array $notes = []): GatewayRefund
    {
        $body = $this->call(fn () => $this->http()
            ->withHeaders(['X-Refund-Idempotency' => $idempotencyKey])
            ->post('/payments/'.rawurlencode($paymentId).'/refund', [
                'amount' => $amount,
                'speed' => 'normal',
                'notes' => array_slice($notes, 0, 15, true),
            ]));

        return $this->refundFrom($body);
    }

    public function parseWebhook(array $payload, ?string $eventId): WebhookEvent
    {
        $type = (string) ($payload['event'] ?? '');
        $payment = data_get($payload, 'payload.payment.entity');
        $refund = data_get($payload, 'payload.refund.entity');

        // Razorpay's documented header is the event id. Without one, the payload itself
        // identifies the delivery.
        $id = filled($eventId) ? (string) $eventId : 'sha256:'.hash('sha256', json_encode($payload));

        return new WebhookEvent(
            $id,
            $type,
            is_array($payment) ? $this->payment($payment) : null,
            is_array($refund) ? $this->refundFrom($refund) : null,
        );
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.razorpay.base_url'))
            ->withBasicAuth($this->secret('key_id'), $this->secret('key_secret'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.razorpay.timeout', 15));
    }

    /**
     * @param  callable(): Response  $request
     * @return array<string, mixed>
     */
    private function call(callable $request): array
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            throw new GatewayException('Razorpay could not be reached: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            $error = $response->json('error.description') ?? $response->body();

            throw new GatewayException("Razorpay returned HTTP {$response->status()}: {$error}");
        }

        return (array) $response->json();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function payment(array $data): GatewayPayment
    {
        return new GatewayPayment(
            (string) $data['id'],
            isset($data['order_id']) ? (string) $data['order_id'] : null,
            (int) ($data['amount'] ?? 0),
            (string) ($data['currency'] ?? ''),
            (string) ($data['status'] ?? ''),
            isset($data['method']) ? (string) $data['method'] : null,
            isset($data['error_code']) ? (string) $data['error_code'] : null,
            isset($data['error_description']) ? (string) $data['error_description'] : null,
            $data,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function refundFrom(array $data): GatewayRefund
    {
        return new GatewayRefund(
            (string) $data['id'],
            (string) ($data['payment_id'] ?? ''),
            (int) ($data['amount'] ?? 0),
            (string) ($data['status'] ?? 'pending'),
            $data,
        );
    }

    private function secret(string $key): string
    {
        $value = (string) config("services.razorpay.{$key}");

        if ($value === '') {
            throw new GatewayException("Razorpay is not configured: set RAZORPAY_".strtoupper($key).' in .env.');
        }

        return $value;
    }
}
