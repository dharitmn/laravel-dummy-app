<?php

use App\Modules\Review\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

// Product reviews, mounted under /api/v1 with route names prefixed "api.shop." (D11).
Route::middleware('throttle:catalog')->group(function () {
    Route::get('products/{slug}/reviews', [ReviewController::class, 'index'])->name('reviews.index');
});

Route::middleware(['auth:sanctum', 'audience:shopper', 'throttle:api'])->group(function () {
    Route::get('products/{slug}/reviews/mine', [ReviewController::class, 'mine'])->name('reviews.mine');
    Route::post('products/{slug}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
});
