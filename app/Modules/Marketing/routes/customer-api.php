<?php

use App\Modules\Marketing\Http\Controllers\Api\CouponController;
use Illuminate\Support\Facades\Route;

// Mounted under /api/v1 with route names prefixed "api.shop.". Shoppers only; rate
// limited so codes cannot be guessed quickly.
Route::middleware(['auth:sanctum', 'audience:shopper', 'throttle:coupon'])->group(function () {
    Route::post('coupons/apply', [CouponController::class, 'apply'])->name('coupons.apply');
});
