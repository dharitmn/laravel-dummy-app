<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inside the customer app only (decision D13): the phone runs its own copy of Laravel,
 * whose website and admin pages would read the phone's empty database. Every web address
 * is therefore sent to the app's screens under /app. Shop links keep their path, so a
 * deep link such as dummyapp://products/steel-bottle or https://{shop}/products/steel-bottle
 * opens /app/products/steel-bottle; anything else (the admin, unknown pages) opens the app
 * home. On the server this middleware does nothing.
 */
class RouteIntoApp
{
    /** Shop paths that have the same screen under /app. */
    private const SHOP_PATHS = [
        'products', 'categories', 'cart', 'wishlist', 'checkout', 'login', 'register',
        'forgot-password', 'reset-password', 'account',
    ];

    /** Paths the app itself needs: its screens, the native bridge, assets, Livewire. */
    private const PASS_THROUGH = ['app', '_native', 'livewire', 'build', 'storage', 'up', 'favicon.ico', 'robots.txt'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('nativephp-internal.running') || ! $request->isMethod('GET')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $first = explode('/', $path)[0];

        if (in_array($first, self::PASS_THROUGH, true) || str_starts_with($first, 'livewire-')) {
            return $next($request);
        }

        $target = in_array($first, self::SHOP_PATHS, true) ? '/app/'.$path : '/app';
        $query = $target !== '/app' || $path === '' ? $request->getQueryString() : null;

        return redirect($target.($query ? '?'.$query : ''));
    }
}
