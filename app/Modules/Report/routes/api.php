<?php

use App\Modules\Report\Http\Controllers\Api\SalesReportController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted under /api/v1/admin with route names prefixed "api.admin.".
Route::middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::get('reports/sales', SalesReportController::class)->name('reports.sales');
});
