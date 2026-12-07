<?php

use App\Modules\Settings\Http\Controllers\Web\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::get('settings', [SettingsController::class, 'index'])
        ->middleware('permission:settings.view')
        ->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.update')
        ->name('settings.update');
});
