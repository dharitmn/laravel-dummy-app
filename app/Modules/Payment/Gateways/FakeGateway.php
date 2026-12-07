<?php

declare(strict_types=1);

namespace App\Modules\Payment\Gateways;

use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Exceptions\GatewayException;
use App\Modules\Payment\Support\GatewayOrder;
use App\Modules\Payment\Support\GatewayPayment;
use App\Modules\Payment\Support\GatewayRefund;
use App\Modules\Payment\Support\WebhookEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A gateway that moves no money, for tests and local development (decision D3). It keeps
 * its state in the cache (arrays only, A14), signs like Razorpay with fake secrets, and
 * accepts Razorpay-shaped webhooks. simulatePayment() stands in for the shopper paying.
 */
class FakeGateway implements PaymentGateway
{
    private const PREFIX = 'fake_gateway:';

    public function name(): string
    {
        return 'fake';
    }

    public function publicKey(): ?string
    {
        return config('services.fake_gateway.key_id');
    }

    public function createOrder(int $amount, string $currency, string $receipt, array $notes = []): GatewayOrder
    {
        $id = 'fake_order_'.Str::lower(Str::random(14));
        $this->put("order:{$id}", ['id' => $id, 'amount' => $amount, 'currency' => $currency, 'receipt' => $receipt, 'payments' => []]);

        return new GatewayOrder($id, $amount, $currency, ['id' => $id, 'receipt' => $receipt]);
    }

    public function verifyCheckoutSignature(string $gatewayOrderId, string $paymentId, string $signature): bool
    {
        return hash_equals(self::checkoutSignature($gatewayOrderId, $paymentId), $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        return $signature !== '' && hash_equals(self::webhookSignature($rawBody), $signature);
    }

    public function fetchPayment(string $paymentId): GatewayPayment
    {
        $data = Cache::get(self::PREFIX."payment:{$paymentId}") ?? throw new GatewayException("Unknown fake payment {$paymentId}.");

        return self::payment($data);
    }

    public function paymentsForOrder(string $gatewayOrderId): array
    {
        $order = Cache::get(self::PREFIX."order:{$gatewayOrderId}") ?? throw new GatewayException("Unknown fake order {$gatewayOrderId}.");

        return array_map(fn (string $id) => $this->fetchPayment($id), $order['payments']);
    }

    public function refund(string $paymentId, int $amount, string $idempotencyKey, array $notes = []): GatewayRefund
    {
        if ($existing = Cache::get(self::PREFIX."refund_key:{$idempotencyKey}")) {
            return self::refundFrom($existing);
        }

        $payment = Cache::get(self::PREFIX."payment:{$paymentId}") ?? throw new GatewayException("Unknown fake payment {$paymentId}.");

        if (! in_array($payment['status'], ['captured', 'refunded'], true)) {
            throw new GatewayException('Only captured payments can be refunded.');
        }

        $refund = ['id' => 'fake_rfnd_'.Str::lower(Str::random(14)), 'payment_id' => $paymentId, 'amount' => $amount, 'status' => 'processed'];
        $payment['amount_refunded'] = ($payment['amount_refunded'] ?? 0) + $amount;
        if ($payment['amount_refunded'] >= $payment['amount']) {
            $payment['status'] = 'refunded';
        }

        $this->put("payment:{$paymentId}", $payment);
        $this->put("refund_key:{$idempotencyKey}", $refund);

        return self::refundFrom($refund);
    }

    public function parseWebhook(array $payload, ?string $eventId): WebhookEvent
    {
        $payment = data_get($payload, 'payload.payment.entity');
        $refund = data_get($payload, 'payload.refund.entity');

        return new WebhookEvent(
            filled($eventId) ? (string) $eventId : 'sha256:'.hash('sha256', json_encode($payload)),
            (string) ($payload['event'] ?? ''),
            is_array($payment) ? self::payment($payment) : null,
            is_array($refund) ? self::refundFrom($refund) : null,
        );
    }

    /**
     * Pretends the shopper paid (or failed to pay) a gateway order. Returns what the
     * checkout widget would hand back to the app.
     *
     * @return array{payment_id: string, signature: string, payment: array<string, mixed>}
     */
    public static function simulatePayment(string $gatewayOrderId, string $status = 'captured', ?int $amount = null): array
    {
        $order = Cache::get(self::PREFIX."order:{$gatewayOrderId}") ?? throw new GatewayException("Unknown fake order {$gatewayOrderId}.");
        $id = 'fake_pay_'.Str::lower(Str::random(14));

        $payment = [
            'id' => $id,
            'order_id' => $gatewayOrderId,
            'amount' => $amount ?? $order['amount'],
            'currency' => $order['currency'],
            'status' => $status,
            'method' => 'upi',
            'error_code' => $status === 'failed' ? 'BAD_REQUEST_ERROR' : null,
            'error_description' => $status === 'failed' ? 'Payment failed (simulated).' : null,
        ];

        $order['payments'][] = $id;
        (new self)->put("order:{$gatewayOrderId}", $order);
        (new self)->put("payment:{$id}", $payment);

        return ['payment_id' => $id, 'signature' => self::checkoutSignature($gatewayOrderId, $id), 'payment' => $payment];
    }

    /**
     * A Razorpay-shaped webhook body for a payment, and its signature.
     *
     * @param  array<string, mixed>  $payment
     * @return array{body: string, signature: string}
     */
    public static function webhook(string $event, array $payment): array
    {
        $body = json_encode([
            'entity' => 'event',
            'event' => $event,
            'contains' => ['payment'],
            'payload' => ['payment' => ['entity' => $payment]],
            'created_at' => time(),
        ]);

        return ['body' => $body, 'signature' => self::webhookSignature($body)];
    }

    public static function checkoutSignature(string $gatewayOrderId, string $paymentId): string
    {
        return hash_hmac('sha256', $gatewayOrderId.'|'.$paymentId, (string) config('services.fake_gateway.key_secret'));
    }

    public static function webhookSignature(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, (string) config('services.fake_gateway.webhook_secret'));
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function put(string $key, array $value): void
    {
        Cache::put(self::PREFIX.$key, $value, now()->addDays(7));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function payment(array $data): GatewayPayment
    {
        return new GatewayPayment(
            (string) $data['id'], $data['order_id'] ?? null, (int) $data['amount'], (string) $data['currency'],
            (string) $data['status'], $data['method'] ?? null, $data['error_code'] ?? null, $data['error_description'] ?? null, $data,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function refundFrom(array $data): GatewayRefund
    {
        return new GatewayRefund((string) $data['id'], (string) $data['payment_id'], (int) $data['amount'], (string) $data['status'], $data);
    }
}
