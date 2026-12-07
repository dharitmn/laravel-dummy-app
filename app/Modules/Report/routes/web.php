<?php

use App\Modules\Report\Http\Controllers\Web\SalesReportController;
use Illuminate\Support\Facades\Route;

// Sales and GST report (staff session). SalesReportRequest checks reports.view.
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::get('reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
    Route::get('reports/sales/daily.csv', [SalesReportController::class, 'daily'])->name('reports.sales.daily');
    Route::get('reports/sales/invoices.csv', [SalesReportController::class, 'invoices'])->name('reports.sales.invoices');
});
