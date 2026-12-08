<?php

use App\Modules\Account\Http\Controllers\Web\ShopperController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Read-only customer screens (staff session). ShopperAccountPolicy checks shoppers.view.
// Staff see shoppers as "customers" (/admin/customers); route names, the permission and
// the code keep "shopper", the name used for storefront accounts since Phase 1 (D2).
Route::middleware(['web', 'auth:web', 'verified'])->group(function () {
    Route::get('customers', [ShopperController::class, 'index'])->name('shoppers.index');
    Route::get('customers/{shopper:uuid}', [ShopperController::class, 'show'])->name('shoppers.show')->withTrashed();

    // Bookmarks from before the rename.
    Route::get('shoppers/{rest?}', function (Request $request, ?string $rest = null) {
        $query = $request->getQueryString();

        return redirect('/admin/customers'.($rest ? '/'.$rest : '').($query ? '?'.$query : ''), 301);
    })->where('rest', '.*');
});
