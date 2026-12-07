<?php

use App\Modules\Cart\Http\Controllers\Api\CartController;
use Illuminate\Support\Facades\Route;

// Cart, mounted by ModuleServiceProvider under /api/v1 with route names prefixed
// "api.shop.". Guests send X-Cart-Token; shoppers send their bearer token.
Route::middleware('throttle:api')->group(function () {
    Route::get('cart', [CartController::class, 'show'])->name('cart.show');
    Route::delete('cart', [CartController::class, 'clear'])->name('cart.clear');
    Route::post('cart/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::put('cart/items/{variant}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('cart/items/{variant}', [CartController::class, 'destroy'])->name('cart.items.destroy');
});

Route::middleware(['auth:sanctum', 'audience:shopper'])->group(function () {
    Route::post('cart/merge', [CartController::class, 'merge'])->name('cart.merge');
});
