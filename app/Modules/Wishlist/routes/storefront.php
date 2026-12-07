<?php

use App\Modules\Wishlist\Http\Controllers\Storefront\WishlistController;
use Illuminate\Support\Facades\Route;

// Storefront wishlist: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10). Signed-in shoppers only.

Route::middleware(['auth:customer', 'throttle:api'])->group(function () {
    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist');
    Route::post('wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('wishlist/{item}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
});
