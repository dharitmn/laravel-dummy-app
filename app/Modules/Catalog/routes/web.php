<?php

use App\Modules\Catalog\Http\Controllers\Web\AttributeController;
use App\Modules\Catalog\Http\Controllers\Web\AttributeValueController;
use App\Modules\Catalog\Http\Controllers\Web\BrandController;
use App\Modules\Catalog\Http\Controllers\Web\CategoryController;
use App\Modules\Catalog\Http\Controllers\Web\HsnCodeController;
use App\Modules\Catalog\Http\Controllers\Web\ProductController;
use App\Modules\Catalog\Http\Controllers\Web\ProductImageController;
use App\Modules\Catalog\Http\Controllers\Web\ProductVariantController;
use Illuminate\Support\Facades\Route;

// Admin catalog screens (staff session). Authorization is done by the catalog policies.
Route::middleware(['web', 'auth:web', 'verified'])->prefix('catalog')->name('catalog.')->group(function () {
    Route::resource('hsn-codes', HsnCodeController::class)->except('show')->parameters(['hsn-codes' => 'hsnCode']);
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('brands', BrandController::class)->except('show');

    Route::resource('attributes', AttributeController::class)->except('show');
    Route::scopeBindings()->group(function () {
        Route::post('attributes/{attribute}/values', [AttributeValueController::class, 'store'])->name('attributes.values.store');
        Route::put('attributes/{attribute}/values/{value}', [AttributeValueController::class, 'update'])->name('attributes.values.update');
        Route::delete('attributes/{attribute}/values/{value}', [AttributeValueController::class, 'destroy'])->name('attributes.values.destroy');
    });

    Route::resource('products', ProductController::class)->except('show');
    Route::post('products/{product}/publish', [ProductController::class, 'publish'])->name('products.publish');
    Route::post('products/{product}/unpublish', [ProductController::class, 'unpublish'])->name('products.unpublish');
    Route::post('products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');

    Route::scopeBindings()->group(function () {
        Route::post('products/{product}/variants', [ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::get('products/{product}/variants/{variant}/edit', [ProductVariantController::class, 'edit'])->name('products.variants.edit');
        Route::put('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])->name('products.variants.update');
        Route::delete('products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])->name('products.variants.destroy');

        Route::post('products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
        Route::put('products/{product}/images/{image}', [ProductImageController::class, 'update'])->name('products.images.update');
        Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
    });
});
