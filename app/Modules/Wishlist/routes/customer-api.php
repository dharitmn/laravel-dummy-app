<?php

use App\Modules\Wishlist\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

// Wishlist, mounted under /api/v1 with route names prefixed "api.shop.". Shoppers only.
Route::middleware(['auth:sanctum', 'audience:shopper'])->group(function () {
    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('wishlist/{item}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
});
