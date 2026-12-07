<?php

use App\Modules\RolePermission\Http\Controllers\Web\RoleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::resource('roles', RoleController::class)->except('show');
});
