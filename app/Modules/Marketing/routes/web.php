<?php

use App\Modules\Marketing\Http\Controllers\Web\CouponController;
use Illuminate\Support\Facades\Route;

// Admin marketing screens (staff session). Authorization by CouponPolicy.
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::resource('coupons', CouponController::class)->except('show');
});
