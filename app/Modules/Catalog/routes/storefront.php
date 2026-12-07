<?php

use App\Modules\Catalog\Http\Controllers\Storefront\CatalogController;
use Illuminate\Support\Facades\Route;

// Storefront catalog pages: mounted at the site root with the "web" middleware and route
// names "shop." (ModuleServiceProvider, decision D10). Public, no account needed.

Route::middleware('throttle:catalog')->group(function () {
    Route::get('/', [CatalogController::class, 'home'])->name('home');
    Route::get('products', [CatalogController::class, 'index'])->name('products.index');
    Route::get('products/{slug}', [CatalogController::class, 'show'])->name('products.show');
    Route::get('categories/{slug}', [CatalogController::class, 'category'])->name('categories.show');
});
