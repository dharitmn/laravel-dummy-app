<?php

use App\Modules\Dashboard\Http\Controllers\Api\DashboardController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted by ModuleServiceProvider.
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
});
