<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "crm:web" or "crm:api". A retired part of the CRM answers 404, as if it were not there
 * (decision D1). The data is untouched; turning the switch back on restores the pages.
 */
class EnsureCrmEnabled
{
    public function handle(Request $request, Closure $next, string $channel = 'web'): Response
    {
        abort_unless(config("crm.{$channel}_enabled", true), 404);

        return $next($request);
    }
}
