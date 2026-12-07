<?php

declare(strict_types=1);

namespace App\Modules\Mobile\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * HTTP client for the central /api/v1 backend. The mobile app is a thin
 * client over the same API the web portal's data lives behind, so both
 * surfaces always see the same database.
 */
class ApiClient
{
    public static function base(): PendingRequest
    {
        // On the device the API is reached over the public tunnel. When these
        // same screens are previewed on the host (browser via ngrok), calling
        // back through the tunnel would deadlock — use the local origin there.
        $insideNative = getenv('NATIVEPHP_PLATFORM') !== false;

        $url = $insideNative
            ? config('services.mobile_api.url')
            : (config('services.mobile_api.internal_url') ?: config('services.mobile_api.url'));

        // The staff app uses the staff API under /api/v1/admin (decision D4).
        return Http::baseUrl(rtrim($url, '/').'/api/v1/admin')
            ->acceptJson()
            // ngrok's free tier shows a browser interstitial without this header.
            ->withHeaders(['ngrok-skip-browser-warning' => 'true'])
            ->connectTimeout(10)
            ->timeout(25);
    }

    public static function authed(): PendingRequest
    {
        return static::base()->withToken((string) session('mobile.token'));
    }

    /** @return array<string> permission names of the logged-in user */
    public static function permissions(): array
    {
        return (array) session('mobile.user.permissions', []);
    }

    public static function can(string $permission): bool
    {
        return in_array($permission, static::permissions(), true);
    }
}
