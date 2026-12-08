<?php

use App\Modules\Checkout\Http\Controllers\Storefront\CheckoutController;
use Illuminate\Support\Facades\Route;

// Storefront checkout: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10). Signed-in shoppers only (guard "customer").

Route::middleware(['auth:customer', 'throttle:api'])->group(function () {
    Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('checkout/addresses', [CheckoutController::class, 'storeAddress'])->name('checkout.addresses.store');
    Route::get('checkout/orders/{order}', [CheckoutController::class, 'complete'])->name('checkout.complete');
});
