<?php

use App\Modules\Mobile\Http\Controllers\MobileAppController;
use App\Modules\Mobile\Http\Controllers\MobileAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile (NativePHP) routes
|--------------------------------------------------------------------------
| The mobile presentation layer. Screens are rendered by the embedded
| Laravel runtime but all data comes from the central API (Sanctum token
| in the session), so the app and the web portal share one database.
*/

Route::prefix('mobile')->name('mobile.')->middleware('web')->group(function () {
    Route::get('login', [MobileAuthController::class, 'create'])->name('login');
    Route::post('login', [MobileAuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::middleware('mobile.auth')->group(function () {
        Route::post('logout', [MobileAuthController::class, 'destroy'])->name('logout');

        Route::get('dashboard', [MobileAppController::class, 'dashboard'])->name('dashboard');

        Route::get('customers', [MobileAppController::class, 'customers'])->name('customers');
        Route::get('customers/create', [MobileAppController::class, 'createCustomer'])->name('customers.create');
        Route::post('customers', [MobileAppController::class, 'storeCustomer'])->name('customers.store');
        Route::get('customers/{uuid}', [MobileAppController::class, 'customer'])->name('customers.show');

        Route::get('projects', [MobileAppController::class, 'projects'])->name('projects');
        Route::get('projects/create', [MobileAppController::class, 'createProject'])->name('projects.create');
        Route::post('projects', [MobileAppController::class, 'storeProject'])->name('projects.store');
        Route::get('projects/{uuid}', [MobileAppController::class, 'project'])->name('projects.show');

        Route::get('notifications', [MobileAppController::class, 'notifications'])->name('notifications');
        Route::patch('notifications/{id}/read', [MobileAppController::class, 'markNotificationRead'])->name('notifications.read');

        Route::view('profile', 'mobile.profile')->name('profile');
        Route::view('settings', 'mobile.settings')->name('settings');
    });
});
