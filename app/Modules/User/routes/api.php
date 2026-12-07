<?php

use App\Modules\User\Http\Controllers\Api\ProfileController;
use App\Modules\User\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted by ModuleServiceProvider.
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::apiResource('users', UserController::class);

    // Multipart avatar uploads must POST; method spoofing handles PUT semantics.
    Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('profile/fcm-token', [ProfileController::class, 'updateFcmToken'])->name('profile.fcm-token');
});
