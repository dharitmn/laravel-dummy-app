<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Support;

use App\Modules\MobileApp\Exceptions\ShopUnreachable;
use App\Modules\MobileApp\Exceptions\SignInRequired;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * The customer app's only way to the shop (decision D13): an HTTP client for the
 * server's shopper API under /api/v1. Prices, stock, tax, coupons and payments are
 * decided there; the app shows the answers and sends the shopper's choices back.
 *
 * Sends the shopper token when signed in and the guest cart token when there is one,
 * keeps a new guest cart token, and turns connection failures into ShopUnreachable and a
 * refused shopper token into SignInRequired.
 */
class ShopApi
{
    public function __construct(private TokenStore $tokens) {}

    /**
     * @param  array<string, mixed>  $query
     */
    public function get(string $path, array $query = []): ApiResult
    {
        return $this->send('GET', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     */
    public function post(string $path, array $body = [], array $headers = []): ApiResult
    {
        return $this->send('POST', $path, $body, $headers);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function put(string $path, array $body = []): ApiResult
    {
        return $this->send('PUT', $path, $body);
    }

    public function delete(string $path): ApiResult
    {
        return $this->send('DELETE', $path);
    }

    public static function baseUrl(): string
    {
        // On the phone the server is reached at MOBILE_API_BASE_URL. Previews on the
        // development machine may use a local address instead (MOBILE_API_INTERNAL_URL).
        $url = config('nativephp-internal.running')
            ? config('services.mobile_api.url')
            : (config('services.mobile_api.internal_url') ?: config('services.mobile_api.url'));

        return rtrim((string) $url, '/').'/api/v1';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    private function send(string $method, string $path, array $payload = [], array $headers = []): ApiResult
    {
        $token = $this->tokens->shopperToken();

        try {
            $response = $this->client($token, $headers)->send(
                $method,
                ltrim($path, '/'),
                $method === 'GET' ? ['query' => $payload] : ['json' => $payload],
            );
        } catch (ConnectionException $e) {
            throw new ShopUnreachable($e->getMessage(), previous: $e);
        }

        if ($response->status() === 401 && $token !== null) {
            $this->tokens->signOut();

            throw new SignInRequired;
        }

        if ($response->serverError()) {
            throw new ShopUnreachable("The shop answered {$response->status()}.");
        }

        $result = ApiResult::fromResponse($response);

        // A guest's first cart call creates a cart and returns its token once.
        if ($token === null && is_string($cartToken = $result->array()['cart_token'] ?? null)) {
            $this->tokens->putCartToken($cartToken);
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function client(?string $token, array $headers): PendingRequest
    {
        $request = Http::baseUrl(self::baseUrl())
            ->acceptJson()
            ->asJson()
            // ngrok's free tier answers with a browser page without this header.
            ->withHeaders(['ngrok-skip-browser-warning' => 'true'] + $headers)
            ->connectTimeout(8)
            ->timeout(20);

        if ($token !== null) {
            $request->withToken($token);
        }

        // Guest cart, or a guest cart to merge on sign-in or registration.
        if (($cartToken = $this->tokens->cartToken()) !== null) {
            $request->withHeaders(['X-Cart-Token' => $cartToken]);
        }

        return $request;
    }
}
