<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The storefront home page ("/") is in app/Modules/Catalog/routes/storefront.php.

// Admin portal entry (decision D10). Module admin pages are mounted under /admin by
// ModuleServiceProvider::loadAdminWebRoutes().
Route::get('admin', function () {
    return auth('web')->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('admin');

// Old admin bookmarks from before the move to /admin answer a permanent redirect. Only
// paths the storefront does not use are listed; catalog screens lost their "catalog/"
// segment (/catalog/products -> /admin/products).
Route::get('{section}/{rest?}', function (Request $request, string $section, ?string $rest = null) {
    $path = $section === 'catalog' ? (string) $rest : trim($section.'/'.$rest, '/');
    // The shopper screens are called customers in the admin.
    $path = (string) preg_replace('#^shoppers(?=/|$)#', 'customers', $path);
    $query = $request->getQueryString();

    return redirect('/admin/'.$path.($query ? '?'.$query : ''), 301);
})->where([
    'section' => 'dashboard|orders|shoppers|users|roles|settings|inventory|shipping-methods|coupons|banners|reports|notifications|profile|catalog',
    'rest' => '.*',
]);
