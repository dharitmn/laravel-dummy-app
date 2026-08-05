<?php

use App\Modules\Dashboard\Http\Controllers\Api\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.')->middleware(['api', 'auth:sanctum'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
});
