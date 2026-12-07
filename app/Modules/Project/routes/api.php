<?php

use App\Modules\Project\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

// Staff API (CRM), mounted by ModuleServiceProvider. Off when crm.api_enabled is off (D1).
Route::middleware(['auth:sanctum', 'audience:staff', 'crm:api'])->group(function () {
    Route::apiResource('projects', ProjectController::class)
        ->parameters(['projects' => 'project:uuid']);
});
