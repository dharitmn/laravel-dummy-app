<?php

use App\Modules\Payment\Http\Controllers\Storefront\PaymentController;
use Illuminate\Support\Facades\Route;

// Storefront online payment: mounted at the site root with the "web" middleware and route
// names "shop." (ModuleServiceProvider, decision D10). Signed-in shoppers, own orders only.

Route::middleware(['auth:customer', 'throttle:api'])->group(function () {
    Route::get('checkout/orders/{order}/pay', [PaymentController::class, 'show'])->name('checkout.pay');
    Route::post('checkout/orders/{order}/verify', [PaymentController::class, 'verify'])->name('checkout.verify');
});
