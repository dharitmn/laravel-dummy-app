<?php

use App\Modules\RolePermission\Http\Controllers\Api\RoleController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted by ModuleServiceProvider.
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::get('permissions', [RoleController::class, 'permissions'])->name('permissions.index');
    Route::apiResource('roles', RoleController::class);
});
