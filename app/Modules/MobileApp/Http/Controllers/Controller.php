<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Controllers;

use App\Modules\MobileApp\Support\ApiResult;
use App\Modules\MobileApp\Support\OfflineCache;
use App\Modules\MobileApp\Support\ShopApi;
use App\Modules\MobileApp\Support\TokenStore;
use Illuminate\Http\RedirectResponse;

/**
 * Base for the customer app screens. Screens hold no shop rules: they call the shopper
 * API through ShopApi and show its answer (decision D13).
 */
abstract class Controller
{
    public function __construct(
        protected ShopApi $api,
        protected TokenStore $tokens,
        protected OfflineCache $cache,
    ) {}

    /**
     * Reads a screen's data, falling back to the copy kept for offline use.
     *
     * @param  array<string, mixed>  $query
     * @return array{result: ApiResult, offline: bool, cached_at: ?string}
     */
    protected function read(string $path, array $query = [], bool $personal = false): array
    {
        $key = $path.($query === [] ? '' : '?'.http_build_query($query));

        $read = $this->cache->read($key, fn () => $this->api->get($path, $query), $personal);

        abort_if($read['result']->notFound(), 404);

        return $read;
    }

    /**
     * Back to the form with the API's refusal: field errors under their fields, anything
     * else (business rules, limits) as an error message.
     */
    protected function refused(ApiResult $result, ?string $errorBag = null): RedirectResponse
    {
        $back = back()->withInput();

        if ($result->invalid()) {
            return $errorBag ? $back->withErrors($result->errors, $errorBag) : $back->withErrors($result->errors);
        }

        return $back->with('error', $result->errorMessage());
    }
}
