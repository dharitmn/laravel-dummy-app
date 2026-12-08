<?php

use App\Modules\Cart\Http\Controllers\Storefront\CartController;
use Illuminate\Support\Facades\Route;

// Storefront cart: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10). Guests and shoppers (guard "customer").

Route::middleware('throttle:api')->group(function () {
    Route::get('cart', [CartController::class, 'show'])->name('cart');
    Route::post('cart/items', [CartController::class, 'store'])->name('cart.add');
    Route::patch('cart/items/{variant}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/items/{variant}', [CartController::class, 'destroy'])->name('cart.remove');
});
