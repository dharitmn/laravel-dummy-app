<?php

use App\Modules\Account\Http\Controllers\Storefront\AccountController;
use App\Modules\Account\Http\Controllers\Storefront\AddressController;
use App\Modules\Account\Http\Controllers\Storefront\PasswordResetController;
use App\Modules\Account\Http\Controllers\Storefront\SessionController;
use Illuminate\Support\Facades\Route;

// Storefront routes: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10). Shoppers use the "customer" guard only.

Route::middleware('guest:customer')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('register', [SessionController::class, 'register'])->name('register');
    Route::post('register', [SessionController::class, 'storeRegistration'])->middleware('throttle:register')->name('register.store');

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('reset-password', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});

Route::middleware('auth:customer')->group(function () {
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('account', [AccountController::class, 'index'])->name('account');
    Route::get('account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:login')->name('account.password.update');

    Route::resource('account/addresses', AddressController::class)
        ->except('show')
        ->names('account.addresses');
});
