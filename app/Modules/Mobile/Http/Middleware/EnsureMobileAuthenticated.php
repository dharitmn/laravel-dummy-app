<?php

declare(strict_types=1);

namespace App\Modules\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mobile screens authenticate against the central API with a Sanctum token
 * held in the embedded app's session — not the local auth guard.
 */
class EnsureMobileAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (blank(session('mobile.token'))) {
            return redirect()->route('mobile.login');
        }

        return $next($request);
    }
}
