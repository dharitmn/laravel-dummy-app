<?php

use App\Modules\MobileApp\Http\Controllers\AccountController;
use App\Modules\MobileApp\Http\Controllers\AuthController;
use App\Modules\MobileApp\Http\Controllers\CartController;
use App\Modules\MobileApp\Http\Controllers\CatalogController;
use App\Modules\MobileApp\Http\Controllers\CheckoutController;
use App\Modules\MobileApp\Http\Middleware\RequireShopper;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer app screens (NativePHP v4, decision D13)
|--------------------------------------------------------------------------
| Loaded by nativephp/mobile itself (middleware group "web"), and only inside the native
| runtime, in tests and under native:* commands, so the server never serves them. Each
| screen is a Blade page in the app's WebView; its data comes from the server's shopper
| API (/api/v1) through App\Modules\MobileApp\Support\ShopApi. Paths mirror the website
| under /app, so RouteIntoApp can open deep links on the matching screen.
| The staff app that used to live under /mobile was retired in Phase 7 (decision D12).
*/

Route::prefix('app')->name('app.')->group(function () {
    Route::get('/', [CatalogController::class, 'home'])->name('home');
    Route::get('welcome', [AuthController::class, 'welcome'])->name('welcome');
    Route::post('welcome', [AuthController::class, 'finishWelcome'])->name('welcome.finish');

    // Catalog
    Route::get('categories', [CatalogController::class, 'categories'])->name('categories');
    Route::get('categories/{slug}', [CatalogController::class, 'category'])->name('categories.show');
    Route::get('products', [CatalogController::class, 'products'])->name('products');
    Route::get('products/{slug}', [CatalogController::class, 'product'])->name('products.show');

    // Cart (guests too)
    Route::get('cart', [CartController::class, 'show'])->name('cart');
    Route::post('cart/items', [CartController::class, 'add'])->name('cart.add');
    Route::put('cart/items/{variant}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/items/{variant}', [CartController::class, 'remove'])->name('cart.remove');

    // Sign-in and registration
    Route::get('login', [AuthController::class, 'login'])->name('login');
    Route::post('login', [AuthController::class, 'authenticate'])->name('login.store');
    Route::get('register', [AuthController::class, 'register'])->name('register');
    Route::post('register', [AuthController::class, 'storeRegistration'])->name('register.store');
    Route::get('forgot-password', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::middleware(RequireShopper::class)->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('wishlist', [CartController::class, 'wishlist'])->name('wishlist');
        Route::post('wishlist', [CartController::class, 'save'])->name('wishlist.store');
        Route::delete('wishlist/{item}', [CartController::class, 'unsave'])->name('wishlist.destroy');
        Route::post('products/{slug}/reviews', [CartController::class, 'review'])->name('reviews.store');

        Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
        Route::post('checkout', [CheckoutController::class, 'place'])->name('checkout.place');
        Route::get('checkout/orders/{order}', [CheckoutController::class, 'complete'])->name('checkout.complete');
        Route::get('checkout/orders/{order}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');
        Route::post('checkout/orders/{order}/pay', [CheckoutController::class, 'verify'])->name('checkout.verify');

        Route::get('account', [AccountController::class, 'index'])->name('account');
        Route::get('account/profile', [AccountController::class, 'profile'])->name('profile');
        Route::put('account/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('account/password', [AccountController::class, 'updatePassword'])->name('profile.password');
        Route::get('account/addresses', [AccountController::class, 'addresses'])->name('addresses');
        Route::get('account/addresses/create', [AccountController::class, 'createAddress'])->name('addresses.create');
        Route::post('account/addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
        Route::get('account/addresses/{address}/edit', [AccountController::class, 'editAddress'])->name('addresses.edit');
        Route::put('account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('addresses.update');
        Route::delete('account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('addresses.destroy');
        Route::get('account/orders', [AccountController::class, 'orders'])->name('orders');
        Route::get('account/orders/{order}', [AccountController::class, 'order'])->name('orders.show');
        Route::post('account/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('orders.cancel');
        Route::get('account/orders/{order}/invoice', [AccountController::class, 'invoice'])->name('orders.invoice');
    });
});
