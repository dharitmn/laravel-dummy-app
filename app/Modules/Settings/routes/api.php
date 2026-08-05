<?php

use App\Modules\Settings\Http\Controllers\Api\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.')->middleware(['api', 'auth:sanctum'])->group(function () {
    Route::get('settings', [SettingsController::class, 'index'])
        ->middleware('permission:settings.view')
        ->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.update')
        ->name('settings.update');
});
