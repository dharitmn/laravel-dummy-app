<?php

use App\Modules\Order\Http\Controllers\Api\ShopperOrderController;
use Illuminate\Support\Facades\Route;

// Mounted under /api/v1 with route names prefixed "api.shop.". Shoppers, own orders only.
Route::middleware(['auth:sanctum', 'audience:shopper'])->group(function () {
    Route::get('orders', [ShopperOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [ShopperOrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/invoice', [ShopperOrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('orders/{order}/cancel', [ShopperOrderController::class, 'cancel'])->name('orders.cancel');
});
