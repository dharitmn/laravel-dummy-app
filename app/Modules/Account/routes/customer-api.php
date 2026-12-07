<?php

use App\Modules\Account\Http\Controllers\Api\ShopperAuthController;
use Illuminate\Support\Facades\Route;

// Shopper API, mounted by ModuleServiceProvider under /api/v1 with route names
// prefixed "api.shop.". Protected routes require a shopper token (decision D2).
Route::post('register', [ShopperAuthController::class, 'register'])
    ->middleware('throttle:register')
    ->name('register');
Route::post('login', [ShopperAuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login');

Route::middleware(['auth:sanctum', 'audience:shopper'])->group(function () {
    Route::post('logout', [ShopperAuthController::class, 'logout'])->name('logout');
    Route::get('me', [ShopperAuthController::class, 'me'])->name('me');
});
