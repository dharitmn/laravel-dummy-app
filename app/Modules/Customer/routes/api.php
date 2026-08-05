<?php

use App\Modules\Customer\Http\Controllers\Api\CustomerController;
use Illuminate\Support\Facades\Route;

// API clients reference customers by immutable UUID, never by numeric id.
Route::prefix('api/v1')->name('api.')->middleware(['api', 'auth:sanctum'])->group(function () {
    Route::apiResource('customers', CustomerController::class)
        ->parameters(['customers' => 'customer:uuid']);
});
