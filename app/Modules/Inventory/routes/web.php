<?php

use App\Modules\Inventory\Http\Controllers\Web\StockController;
use App\Modules\Inventory\Http\Controllers\Web\StockMovementController;
use Illuminate\Support\Facades\Route;

// Admin stock screens (staff session). Authorization is done by InventoryPolicy.
Route::middleware(['web', 'auth:web', 'verified'])->prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/', [StockController::class, 'index'])->name('index');
    Route::get('movements', [StockMovementController::class, 'index'])->name('movements.index');
    Route::get('variants/{variant}', [StockController::class, 'show'])->name('variants.show');
    Route::post('variants/{variant}/adjustments', [StockController::class, 'adjust'])->name('variants.adjust');
    Route::put('variants/{variant}/threshold', [StockController::class, 'threshold'])->name('variants.threshold');
});
