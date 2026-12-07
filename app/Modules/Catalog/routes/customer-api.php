<?php

use App\Modules\Catalog\Http\Controllers\Api\StorefrontCatalogController;
use Illuminate\Support\Facades\Route;

// Public catalog, mounted by ModuleServiceProvider under /api/v1 with route names
// prefixed "api.shop.". No account needed.
Route::middleware('throttle:catalog')->group(function () {
    Route::get('home', [StorefrontCatalogController::class, 'home'])->name('home');
    Route::get('categories', [StorefrontCatalogController::class, 'categories'])->name('categories.index');
    Route::get('brands', [StorefrontCatalogController::class, 'brands'])->name('brands.index');
    Route::get('products', [StorefrontCatalogController::class, 'products'])->name('products.index');
    // Before {slug}, so "search" is not read as a product slug.
    Route::get('products/search', [StorefrontCatalogController::class, 'search'])->name('products.search');
    Route::get('products/{slug}', [StorefrontCatalogController::class, 'show'])->name('products.show');
});
