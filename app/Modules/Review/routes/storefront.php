<?php

use App\Modules\Review\Http\Controllers\Storefront\ReviewController;
use Illuminate\Support\Facades\Route;

// Storefront review form: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10). Signed-in shoppers only (D11).

Route::middleware(['auth:customer', 'throttle:api'])->group(function () {
    Route::post('products/{slug}/reviews', [ReviewController::class, 'store'])->name('products.reviews.store');
});
