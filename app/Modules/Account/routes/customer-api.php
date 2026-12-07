<?php

use App\Modules\Account\Http\Controllers\Api\ShopperAddressController;
use App\Modules\Account\Http\Controllers\Api\ShopperAuthController;
use App\Modules\Account\Http\Controllers\Api\ShopperPasswordResetController;
use App\Modules\Account\Http\Controllers\Api\ShopperProfileController;
use Illuminate\Support\Facades\Route;

// Shopper API, mounted by ModuleServiceProvider under /api/v1 with route names
// prefixed "api.shop.". Protected routes require a shopper token (decision D2).
Route::post('register', [ShopperAuthController::class, 'register'])
    ->middleware('throttle:register')
    ->name('register');
Route::post('login', [ShopperAuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login');
Route::post('forgot-password', [ShopperPasswordResetController::class, 'forgot'])
    ->middleware('throttle:password-reset')
    ->name('password.forgot');
Route::post('reset-password', [ShopperPasswordResetController::class, 'reset'])
    ->middleware('throttle:password-reset')
    ->name('password.reset');

Route::middleware(['auth:sanctum', 'audience:shopper'])->group(function () {
    Route::post('logout', [ShopperAuthController::class, 'logout'])->name('logout');
    Route::get('me', [ShopperAuthController::class, 'me'])->name('me');

    Route::get('profile', [ShopperProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [ShopperProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ShopperProfileController::class, 'password'])->name('profile.password');

    Route::get('addresses', [ShopperAddressController::class, 'index'])->name('addresses.index');
    Route::post('addresses', [ShopperAddressController::class, 'store'])->name('addresses.store');
    Route::put('addresses/{address}', [ShopperAddressController::class, 'update'])->name('addresses.update');
    Route::delete('addresses/{address}', [ShopperAddressController::class, 'destroy'])->name('addresses.destroy');
});
