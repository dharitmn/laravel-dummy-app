<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Telescope is a dev tool for the web portal only. Never register it inside
        // the NativePHP shell: APP_ENV is "local" there too, debug builds can ship
        // dev packages, and the Android PHP build lacks gethostname(), which
        // Telescope calls on every request.
        $insideNativeShell = env('NATIVEPHP_RUNNING') || getenv('NATIVEPHP_PLATFORM') !== false || ! empty($_SERVER['NATIVEPHP_PLATFORM']);

        if ($this->app->environment('local') && ! $insideNativeShell && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // HTTPS URLs for ngrok — but never inside the NativePHP shell, which
        // serves the embedded app over plain http://127.0.0.1.
        $insideNativeShell = ! empty($_SERVER['NATIVEPHP_PLATFORM']) || getenv('NATIVEPHP_PLATFORM') !== false;

        if (app()->environment('local') && ! $insideNativeShell) {
            URL::forceScheme('https');
        }
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        // Storefront header: units in this visitor's cart (guest or signed-in shopper) and
        // the top-level categories for the navigation bar.
        View::composer('components.shop-layout', function ($view) {
            $view->with([
                'cartCount' => app(\App\Modules\Cart\Support\StorefrontCart::class)->count(),
                'navCategories' => app(\App\Modules\Catalog\Services\StorefrontCatalogService::class)->categoryTree(),
            ]);
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        // Shopper sign-ups (public endpoint): limit account creation per client IP.
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Public catalog browsing (storefront and customer app).
        RateLimiter::for('catalog', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        // Payment gateway webhooks, per IP. Generous: gateways retry bursts.
        RateLimiter::for('webhooks', function (Request $request) {
            return Limit::perMinute(300)->by($request->ip());
        });

        // Coupon checks, per shopper, so codes cannot be guessed quickly.
        RateLimiter::for('coupon', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        // Shopper password reset requests and submissions (public endpoints).
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
    }
}
