<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Middleware;

use App\Modules\Shared\Enums\TokenAudience;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Usage: ->middleware(['auth:sanctum', 'audience:staff']).
 *
 * Requires both the right account type (staff User or ShopperAccount) and a
 * token carrying the matching ability. Checking the model as well as the
 * ability means a token issued with the wrong abilities still cannot reach
 * the other audience's routes.
 */
class EnsureTokenAudience
{
    public function handle(Request $request, Closure $next, string $audience): Response
    {
        $expected = TokenAudience::from($audience);
        $user = $request->user();

        if (! $user instanceof ($expected->modelClass())) {
            throw new AccessDeniedHttpException('This account cannot access this resource.');
        }

        $token = $user->currentAccessToken();

        // A TransientToken means Sanctum authenticated a first-party session
        // cookie instead of a bearer token; the guard already matched the model.
        $allowed = $token instanceof TransientToken
            || ($token !== null && $token->can($expected->value));

        if (! $allowed) {
            throw new AccessDeniedHttpException('This token cannot access this resource.');
        }

        return $next($request);
    }
}
