<?php

use App\Modules\Auth\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// Staff API. Mounted by ModuleServiceProvider under /api/v1/admin (and the
// legacy /api/v1 until Phase 4); the provider adds the prefix, the route
// name prefix and the "api" middleware group.
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:6,1')
        ->name('forgot-password');

    Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });
});
