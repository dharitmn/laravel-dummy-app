<?php

use App\Modules\Order\Http\Controllers\Web\InvoiceController;
use Illuminate\Support\Facades\Route;

// Storefront routes: mounted at the site root with the "web" middleware and route names
// "shop." (ModuleServiceProvider, decision D10).

// Printable invoice behind a temporary signed link (shopper API download_url). No sign-in.
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('invoices/{invoice:uuid}', [InvoiceController::class, 'signed'])->name('invoices.signed');
});
