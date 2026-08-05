<?php

use App\Modules\RolePermission\Http\Controllers\Api\RoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.')->middleware(['api', 'auth:sanctum'])->group(function () {
    Route::get('permissions', [RoleController::class, 'permissions'])->name('permissions.index');
    Route::apiResource('roles', RoleController::class);
});
