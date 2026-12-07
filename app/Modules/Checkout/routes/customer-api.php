<?php

use App\Modules\Checkout\Http\Controllers\Api\CheckoutController;
use Illuminate\Support\Facades\Route;

// Checkout, mounted under /api/v1 with route names prefixed "api.shop.". Shoppers only.
Route::middleware(['auth:sanctum', 'audience:shopper', 'throttle:api'])->group(function () {
    Route::post('checkout/quote', [CheckoutController::class, 'quote'])->name('checkout.quote');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
});
