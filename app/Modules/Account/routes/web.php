<?php

use App\Modules\Account\Http\Controllers\Web\ShopperController;
use Illuminate\Support\Facades\Route;

// Read-only shopper screens (staff session). ShopperAccountPolicy checks shoppers.view.
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::get('shoppers', [ShopperController::class, 'index'])->name('shoppers.index');
    Route::get('shoppers/{shopper:uuid}', [ShopperController::class, 'show'])->name('shoppers.show')->withTrashed();
});
