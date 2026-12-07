<?php

use App\Modules\Customer\Http\Controllers\Web\CustomerController;
use Illuminate\Support\Facades\Route;

// CRM pages; hidden when crm.web_enabled is off (decision D1).
Route::middleware(['web', 'auth:web', 'verified', 'crm:web'])->group(function () {
    Route::resource('customers', CustomerController::class);
});
