<?php

use App\Modules\Payment\Http\Controllers\Api\PaymentController;
use App\Modules\Payment\Http\Controllers\Api\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// Mounted under /api/v1 with route names prefixed "api.shop.".
Route::middleware(['auth:sanctum', 'audience:shopper', 'throttle:api'])->group(function () {
    Route::post('payments/intent', [PaymentController::class, 'intent'])->name('payments.intent');
    Route::post('payments/verify', [PaymentController::class, 'verify'])->name('payments.verify');
});

// Gateway webhooks: no token; the gateway signature is checked in PaymentService.
Route::post('payments/webhook/{gateway}', PaymentWebhookController::class)
    ->where('gateway', '[a-z]+')
    ->middleware('throttle:webhooks')
    ->name('payments.webhook');
