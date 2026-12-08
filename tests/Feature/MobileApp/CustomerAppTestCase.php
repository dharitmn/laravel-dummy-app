<?php

namespace Tests\Feature\MobileApp;

use App\Modules\MobileApp\Support\TokenStore;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;

/**
 * The customer app (decision D13) talks to the shop only through the shopper API. These
 * tests build a real store, take real answers from /api/v1 (fromServer) and hand them to
 * the app through a faked HTTP client (fakeShop), so the screens are checked against the
 * API's actual shapes and every request the app sends can be inspected.
 */
abstract class CustomerAppTestCase extends TestCase
{
    use PlacesOrders, RefreshDatabase;

    protected string $credentials;

    /** When true, the faked shop cannot be reached. */
    protected bool $shopOffline = false;

    /** @var array<string, mixed> */
    private array $shopRoutes = [];

    private bool $shopFaked = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStore();
        Notification::fake();

        config([
            'services.mobile_api.url' => 'https://shop.test',
            'services.mobile_api.internal_url' => null,
            // Offline copies stay in memory, not in the developer's storage folder.
            'cache.stores.file' => ['driver' => 'array', 'serialize' => true],
        ]);

        $this->credentials = sys_get_temp_dir().DIRECTORY_SEPARATOR.'customer-app-'.Str::random(12).'.credentials';
        $this->app->scoped(TokenStore::class, fn () => new TokenStore($this->credentials));
    }

    protected function tearDown(): void
    {
        File::delete($this->credentials);

        parent::tearDown();
    }

    /** A fresh view of the credentials file, as the next app start would read it. */
    protected function tokens(): TokenStore
    {
        return new TokenStore($this->credentials);
    }

    protected function onboarded(): static
    {
        $this->tokens()->markOnboarded();
        $this->app->forgetScopedInstances();

        return $this;
    }

    protected function signedIn(): static
    {
        $this->tokens()->signIn('7|app-test-token', [
            'uuid' => $this->shopper->uuid, 'name' => $this->shopper->name, 'email' => $this->shopper->email, 'phone' => null,
        ]);
        $this->tokens()->markOnboarded();
        $this->app->forgetScopedInstances();

        return $this;
    }

    /**
     * A real answer from the shopper API, decoded.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    protected function fromServer(string $method, string $path, array $data = [], bool $asShopper = false, array $headers = []): array
    {
        if ($asShopper) {
            $this->actingAsShopperToken($this->shopper);
        }

        return $this->json($method, "/api/v1/{$path}", $data, $headers)->json();
    }

    /**
     * Fakes the shop. Keys are "METHOD path" patterns (Str::is) under /api/v1; values are
     * a JSON body answered with 200, or a closure returning a response. Later calls add or
     * replace routes.
     *
     * @param  array<string, array<string, mixed>|Closure(Request): mixed>  $routes
     */
    protected function fakeShop(array $routes): void
    {
        $this->shopRoutes = array_merge($this->shopRoutes, $routes);

        if ($this->shopFaked) {
            return;
        }

        $this->shopFaked = true;
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if ($this->shopOffline) {
                return Http::failedConnection()($request);
            }

            $key = $request->method().' '.$this->apiPath($request);

            foreach (array_reverse($this->shopRoutes, true) as $pattern => $answer) {
                if (Str::is($pattern, $key)) {
                    return $answer instanceof Closure ? $answer($request) : Http::response($answer);
                }
            }

            return Http::response(['success' => false, 'message' => "Not faked: {$key}"], 404);
        });
    }

    /** The last request the app sent to "METHOD path". */
    protected function sent(string $method, string $path): Request
    {
        $found = collect(Http::recorded())
            ->map(fn (array $pair) => $pair[0])
            ->filter(fn (Request $request) => $request->method() === $method && $this->apiPath($request) === $path)
            ->last();

        $this->assertNotNull($found, "The app did not send {$method} {$path}.");

        return $found;
    }

    private function apiPath(Request $request): string
    {
        return Str::after((string) parse_url($request->url(), PHP_URL_PATH), '/api/v1/');
    }
}
