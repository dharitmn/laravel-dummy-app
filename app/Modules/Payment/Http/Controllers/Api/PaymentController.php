<?php

declare(strict_types=1);

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Order\Http\Controllers\Api\ShopperOrderController;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PaymentService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Online payment for the shopper's own pending orders.
 */
class PaymentController extends Controller
{
    use ApiResponses;

    public function __construct(protected PaymentService $payments)
    {
    }

    public function intent(Request $request): JsonResponse
    {
        $data = $request->validate(['order_id' => ['required', 'uuid']]);
        $order = ShopperOrderController::findOwn($request, $data['order_id']);

        return $this->success($this->payments->createIntent($order));
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'uuid'],
            'gateway_order_id' => ['required', 'string', 'max:64'],
            'gateway_payment_id' => ['required', 'string', 'max:64'],
            'signature' => ['required', 'string', 'max:256'],
        ]);

        $order = ShopperOrderController::findOwn($request, $data['order_id']);
        $order = $this->payments->verify($order, $data['gateway_order_id'], $data['gateway_payment_id'], $data['signature']);
        $payment = Payment::query()->where('order_id', $order->id)->where('gateway_payment_id', $data['gateway_payment_id'])->first();

        $message = match (true) {
            $payment !== null && $this->payments->isOrphan($payment, $order) => 'We received this payment after the order was closed or already paid. It is being refunded automatically.',
            $order->payment_status->value === 'paid' => 'Payment received. Your order is confirmed.',
            default => 'Payment not completed.',
        };

        return $this->success(new OrderResource($order->load(['items', 'addresses', 'histories'])), $message);
    }
}
