<?php

use App\Modules\Order\Http\Controllers\Api\StaffOrderController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted under /api/v1/admin with route names prefixed "api.admin.".
// Orders are addressed by UUID.
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::get('orders', [StaffOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order:uuid}', [StaffOrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order:uuid}/invoice', [StaffOrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('orders/{order:uuid}/status', [StaffOrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('orders/{order:uuid}/cancel', [StaffOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order:uuid}/return', [StaffOrderController::class, 'markReturned'])->name('orders.return');
    Route::post('orders/{order:uuid}/refunds', [StaffOrderController::class, 'refund'])->name('orders.refunds.store');
});
