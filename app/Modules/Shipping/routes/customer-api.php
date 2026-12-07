<?php

use App\Modules\Shipping\Http\Controllers\Api\ShippingMethodController;
use Illuminate\Support\Facades\Route;

// Mounted under /api/v1 with route names prefixed "api.shop.". Public.
Route::get('shipping-methods', [ShippingMethodController::class, 'index'])
    ->middleware('throttle:catalog')
    ->name('shipping-methods.index');
