<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Middleware;

use App\Modules\MobileApp\Support\TokenStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * App screens that need a signed-in shopper. The token itself is checked by the server
 * on every call; this only sends a signed-out shopper to the sign-in screen first and
 * remembers where they were going.
 */
class RequireShopper
{
    public function __construct(private TokenStore $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->tokens->signedIn()) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('app.intended', $request->fullUrl());
        }

        return redirect()->route('app.login')->with('error', 'Sign in to continue.');
    }
}
