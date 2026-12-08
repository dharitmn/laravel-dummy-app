<?php

use App\Modules\Review\Http\Controllers\Web\ReviewController;
use Illuminate\Support\Facades\Route;

// Admin review moderation (staff session), mounted under /admin. ProductReviewPolicy.
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('reviews/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('reviews/{review}/reject', [ReviewController::class, 'reject'])->name('reviews.reject');
});
