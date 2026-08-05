<?php

use App\Modules\Project\Http\Controllers\Web\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::resource('projects', ProjectController::class);
});
