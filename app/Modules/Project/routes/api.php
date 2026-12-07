<?php

use App\Modules\Project\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

// Staff API (CRM), mounted by ModuleServiceProvider.
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::apiResource('projects', ProjectController::class)
        ->parameters(['projects' => 'project:uuid']);
});
