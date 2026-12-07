<?php

use App\Modules\Customer\Http\Controllers\Api\CustomerController;
use Illuminate\Support\Facades\Route;

// Staff API (CRM), mounted by ModuleServiceProvider. API clients reference
// customers by immutable UUID, never by numeric id. Off when crm.api_enabled is off (D1).
Route::middleware(['auth:sanctum', 'audience:staff', 'crm:api'])->group(function () {
    Route::apiResource('customers', CustomerController::class)
        ->parameters(['customers' => 'customer:uuid']);
});
