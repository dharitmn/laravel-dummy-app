<?php

declare(strict_types=1);

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Exceptions\GatewayException;
use App\Modules\Payment\Exceptions\PaymentRuleViolation;
use App\Modules\Payment\Services\PaymentGatewayManager;
use App\Modules\Payment\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gateway webhooks. No token: the signature over the raw body is the authentication.
 * Answers 2xx quickly (processing is queued); a bad signature answers 400 so it shows in
 * the gateway's delivery log.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, PaymentService $payments, PaymentGatewayManager $gateways): JsonResponse
    {
        if (! $gateways->exists($gateway)) {
            return response()->json(['success' => false, 'message' => 'Unknown gateway.'], 404);
        }

        try {
            $new = $payments->receiveWebhook(
                $gateway,
                $request->getContent(),
                (string) $request->header('X-Razorpay-Signature', ''),
                $request->header('X-Razorpay-Event-Id'),
            );
        } catch (PaymentRuleViolation $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (GatewayException) {
            // A driver that may not run here (the fake gateway in production).
            return response()->json(['success' => false, 'message' => 'Unknown gateway.'], 404);
        }

        return response()->json(['success' => true, 'message' => $new ? 'Received.' : 'Already received.']);
    }
}
