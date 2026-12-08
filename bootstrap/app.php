<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust forwarded headers for local Cloudflare Tunnel testing.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );

        // Inside the customer app only: every web address opens the matching app screen
        // under /app (decision D13). Does nothing on the server.
        $middleware->prepend(\App\Modules\MobileApp\Http\Middleware\RouteIntoApp::class);

        // Guests go to the sign-in page of the area they asked for (decision D10): the
        // admin portal (/admin) or the storefront.
        $middleware->redirectGuestsTo(function (Request $request) {
            return $request->is('admin', 'admin/*') ? route('login') : route('shop.login');
        });

        // Signed-in users who open a sign-in page go to the home of that area.
        $middleware->redirectUsersTo(function (Request $request) {
            return $request->is('admin', 'admin/*') ? route('dashboard') : route('shop.account');
        });

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'audience' => \App\Modules\Shared\Http\Middleware\EnsureTokenAudience::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A refused business rule is a normal answer (422 or an error toast), not a
        // failure: keep it out of the error log (K34). Gateway and refund failures are
        // still logged where they happen.
        $exceptions->dontReport(\App\Modules\Shared\Exceptions\BusinessRuleViolation::class);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Keep API error payloads in the same envelope the ApiResponses trait uses.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'errors' => null,
                ], 401);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'This action is unauthorized.',
                    'errors' => null,
                ], 403);
            }
        });

        // Also policies that deny as not found (Response::denyAsNotFound() raises a plain
        // HttpException with status 404).
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('api/*') && $e->getStatusCode() === 404) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found.',
                    'errors' => null,
                ], 404);
            }
        });
    })->create();
