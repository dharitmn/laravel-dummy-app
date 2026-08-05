<?php

use App\Modules\Customer\Http\Controllers\Web\CustomerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::resource('customers', CustomerController::class);
});
