<?php

namespace Tests\Unit\Payment;

use App\Modules\Payment\Exceptions\GatewayException;
use App\Modules\Payment\Gateways\RazorpayGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Phase 4 task 4.6: the Razorpay driver against a faked HTTP API. No request leaves the
 * machine (Http::preventStrayRequests).
 */
class RazorpayGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['services.razorpay' => [
            'key_id' => 'rzp_test_key',
            'key_secret' => 'test_secret',
            'webhook_secret' => 'hook_secret',
            'base_url' => 'https://api.razorpay.test/v1',
            'timeout' => 5,
        ]]);
    }

    public function test_it_creates_an_order_with_basic_auth(): void
    {
        Http::fake(['api.razorpay.test/v1/orders' => Http::response(['id' => 'order_ABC', 'amount' => 123000, 'currency' => 'INR', 'status' => 'created'])]);

        $order = app(RazorpayGateway::class)->createOrder(123000, 'INR', 'ORD-261207-AAAAAA', ['order_id' => 'uuid-1']);

        $this->assertSame(['order_ABC', 123000, 'INR'], [$order->id, $order->amount, $order->currency]);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('rzp_test_key:test_secret'))
            && $request['amount'] === 123000
            && $request['receipt'] === 'ORD-261207-AAAAAA'
            && ! isset($request['payment_capture']));
    }

    public function test_checkout_and_webhook_signatures(): void
    {
        $gateway = app(RazorpayGateway::class);
        $signature = hash_hmac('sha256', 'order_ABC|pay_XYZ', 'test_secret');

        $this->assertTrue($gateway->verifyCheckoutSignature('order_ABC', 'pay_XYZ', $signature));
        $this->assertFalse($gateway->verifyCheckoutSignature('order_ABC', 'pay_OTHER', $signature));

        $body = '{"event":"payment.captured"}';
        $this->assertTrue($gateway->verifyWebhookSignature($body, hash_hmac('sha256', $body, 'hook_secret')));
        $this->assertFalse($gateway->verifyWebhookSignature($body, hash_hmac('sha256', $body, 'test_secret')));
        $this->assertFalse($gateway->verifyWebhookSignature($body, ''));

        config(['services.razorpay.webhook_secret' => '']);
        $this->assertFalse($gateway->verifyWebhookSignature($body, hash_hmac('sha256', $body, '')));
    }

    public function test_it_reads_payments_and_parses_webhooks(): void
    {
        Http::fake([
            'api.razorpay.test/v1/payments/pay_XYZ' => Http::response(['id' => 'pay_XYZ', 'order_id' => 'order_ABC', 'amount' => 123000, 'currency' => 'INR', 'status' => 'captured', 'method' => 'upi']),
            'api.razorpay.test/v1/orders/order_ABC/payments' => Http::response(['items' => [['id' => 'pay_1', 'order_id' => 'order_ABC', 'amount' => 123000, 'currency' => 'INR', 'status' => 'failed']]]),
        ]);
        $gateway = app(RazorpayGateway::class);

        $payment = $gateway->fetchPayment('pay_XYZ');
        $this->assertTrue($payment->wasCaptured());
        $this->assertSame(['order_ABC', 'upi'], [$payment->orderId, $payment->method]);
        $this->assertSame('failed', $gateway->paymentsForOrder('order_ABC')[0]->status);

        $event = $gateway->parseWebhook([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_XYZ', 'order_id' => 'order_ABC', 'amount' => 123000, 'currency' => 'INR', 'status' => 'captured']]],
        ], 'evt_123');
        $this->assertSame(['evt_123', 'payment.captured', 'pay_XYZ'], [$event->id, $event->type, $event->payment->id]);
    }

    public function test_refunds_send_the_idempotency_header(): void
    {
        Http::fake(['api.razorpay.test/v1/payments/pay_XYZ/refund' => Http::response(['id' => 'rfnd_1', 'payment_id' => 'pay_XYZ', 'amount' => 5000, 'status' => 'processed'])]);

        $refund = app(RazorpayGateway::class)->refund('pay_XYZ', 5000, 'key-123');

        $this->assertSame(['rfnd_1', 5000, 'processed'], [$refund->id, $refund->amount, $refund->status]);
        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Refund-Idempotency', 'key-123') && $request['speed'] === 'normal');
    }

    public function test_api_errors_and_missing_keys_become_gateway_exceptions(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'BAD_REQUEST_ERROR', 'description' => 'Amount too small']], 400)]);

        try {
            app(RazorpayGateway::class)->createOrder(50, 'INR', 'X');
            $this->fail('No exception.');
        } catch (GatewayException $e) {
            $this->assertStringContainsString('Amount too small', $e->getMessage());
        }

        config(['services.razorpay.key_secret' => '']);
        $this->expectException(GatewayException::class);
        $this->expectExceptionMessage('RAZORPAY_KEY_SECRET');
        app(RazorpayGateway::class)->createOrder(5000, 'INR', 'X');
    }
}
