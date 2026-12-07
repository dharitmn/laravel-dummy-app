<?php

use App\Modules\Order\Http\Controllers\Web\InvoiceController;
use App\Modules\Order\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;

// Admin order screens (staff session). Orders are addressed by UUID; OrderPolicy and the
// form requests check permissions.
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order:uuid}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order:uuid}/invoice', [InvoiceController::class, 'show'])->name('orders.invoice');
    Route::post('orders/{order:uuid}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('orders/{order:uuid}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order:uuid}/return', [OrderController::class, 'markReturned'])->name('orders.return');
    Route::post('orders/{order:uuid}/refunds', [OrderController::class, 'refund'])->name('orders.refunds.store');
});

// Printable invoice behind a temporary signed link (shopper API download_url). No sign-in.
Route::middleware(['web', 'signed', 'throttle:30,1'])->group(function () {
    Route::get('invoices/{invoice:uuid}', [InvoiceController::class, 'signed'])->name('invoices.signed');
});
