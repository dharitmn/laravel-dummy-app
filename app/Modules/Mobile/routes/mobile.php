<?php

use App\Modules\Mobile\Http\Controllers\MobileAppController;
use App\Modules\Mobile\Http\Controllers\MobileAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile (NativePHP) routes
|--------------------------------------------------------------------------
| These render the mobile presentation layer. Inside the NativePHP shell
| the app talks to itself over the embedded server, so the standard web
| session guard applies. The same routes also work in a browser for
| development previews.
*/

Route::prefix('mobile')->name('mobile.')->middleware('web')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [MobileAuthController::class, 'create'])->name('login');
        Route::post('login', [MobileAuthController::class, 'store'])
            ->middleware('throttle:login')
            ->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [MobileAuthController::class, 'destroy'])->name('logout');

        Route::get('dashboard', [MobileAppController::class, 'dashboard'])->name('dashboard');

        Route::get('customers', [MobileAppController::class, 'customers'])->name('customers');
        Route::get('customers/{customer}', [MobileAppController::class, 'customer'])->name('customers.show');

        Route::get('projects', [MobileAppController::class, 'projects'])->name('projects');
        Route::get('projects/{project}', [MobileAppController::class, 'project'])->name('projects.show');

        Route::get('notifications', [MobileAppController::class, 'notifications'])->name('notifications');
        Route::patch('notifications/{id}/read', [MobileAppController::class, 'markNotificationRead'])->name('notifications.read');

        Route::view('profile', 'mobile.profile')->name('profile');
        Route::view('settings', 'mobile.settings')->name('settings');
    });
});
