<?php

use App\Modules\Shipping\Http\Controllers\Web\ShippingMethodController;
use Illuminate\Support\Facades\Route;

// Admin shipping screens (staff session). Authorization by ShippingMethodPolicy.
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::resource('shipping-methods', ShippingMethodController::class)->except('show');
});
