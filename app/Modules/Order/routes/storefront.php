<?php

use App\Modules\Order\Http\Controllers\Storefront\OrderController;
use App\Modules\Order\Http\Controllers\Web\InvoiceController;
use Illuminate\Support\Facades\Route;

// Storefront routes: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10).

// Printable invoice behind a temporary signed link (shopper API download_url). No sign-in.
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('invoices/{invoice:uuid}', [InvoiceController::class, 'signed'])->name('invoices.signed');
});

// The signed-in shopper's orders (guard "customer"), own orders only.
Route::middleware(['auth:customer', 'throttle:api'])->group(function () {
    Route::get('account/orders', [OrderController::class, 'index'])->name('account.orders.index');
    Route::get('account/orders/{order}', [OrderController::class, 'show'])->name('account.orders.show');
    Route::post('account/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('account.orders.cancel');
    Route::get('account/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('account.orders.invoice');
});
