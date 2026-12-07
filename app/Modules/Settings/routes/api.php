<?php

use App\Modules\Settings\Http\Controllers\Api\SettingsController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted by ModuleServiceProvider.
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::get('settings', [SettingsController::class, 'index'])
        ->middleware('permission:settings.view')
        ->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.update')
        ->name('settings.update');
});
