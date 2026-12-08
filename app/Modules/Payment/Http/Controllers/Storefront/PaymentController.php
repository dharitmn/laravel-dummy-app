<?php

declare(strict_types=1);

namespace App\Modules\Payment\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Http\Controllers\Api\ShopperOrderController;
use App\Modules\Payment\Services\PaymentService;
use App\Modules\Shared\Exceptions\BusinessRuleViolation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Online payment on the storefront website (decision D10). The page opens the gateway's
 * checkout widget with an intent from PaymentService::createIntent(); the widget's result
 * is posted back and checked by PaymentService::verify(), which reads the status and amount
 * from the gateway itself. The browser's word that a payment succeeded is never trusted.
 */
class PaymentController extends Controller
{
    public function __construct(protected PaymentService $payments)
    {
    }

    public function show(Request $request, string $order): View|RedirectResponse
    {
        $model = ShopperOrderController::findOwn($request, $order);

        try {
            $intent = $this->payments->createIntent($model);
        } catch (BusinessRuleViolation $e) {
            return redirect()->route('shop.checkout.complete', $model->uuid)->with('error', $e->getMessage());
        }

        return view('shop.checkout.pay', [
            'order' => $model,
            'intent' => $intent,
        ]);
    }

    public function verify(Request $request, string $order): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:64'],
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'max:256'],
        ]);

        $model = ShopperOrderController::findOwn($request, $order);
        $model = $this->payments->verify($model, $data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);
        $message = $this->payments->outcomeMessage($model, $data['razorpay_payment_id']);

        return redirect()->route('shop.checkout.complete', $model->uuid)
            ->with($model->payment_status->value === 'paid' ? 'success' : 'error', $message);
    }
}
