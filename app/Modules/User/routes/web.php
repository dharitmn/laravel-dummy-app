<?php

use App\Modules\User\Http\Controllers\Web\ProfileController;
use App\Modules\User\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::resource('users', UserController::class)->except('show');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
