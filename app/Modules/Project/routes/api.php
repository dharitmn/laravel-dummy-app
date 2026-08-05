<?php

use App\Modules\Project\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('api.')->middleware(['api', 'auth:sanctum'])->group(function () {
    Route::apiResource('projects', ProjectController::class)
        ->parameters(['projects' => 'project:uuid']);
});
