<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Support;

use App\Modules\MobileApp\Exceptions\ShopUnreachable;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Offline reading for the customer app (decision D13). Every successful read of a screen
 * is kept on the phone; when the shop cannot be reached the last copy is shown with an
 * offline notice. Only plain arrays are stored (A14). Shopper data (cart, orders,
 * addresses) is keyed by account, encrypted like the token store, and dropped on sign-out.
 */
class OfflineCache
{
    /** Copies older than this are not shown. */
    private const KEEP_DAYS = 7;

    public function __construct(private TokenStore $tokens) {}

    /**
     * Runs $read (an API call). A successful answer is stored and returned; when the shop
     * is unreachable, the stored copy is returned instead, or the exception is rethrown.
     *
     * @param  Closure(): ApiResult  $read
     * @return array{result: ApiResult, offline: bool, cached_at: ?string}
     */
    public function read(string $key, Closure $read, bool $personal = false): array
    {
        $key = $this->key($key, $personal);

        try {
            $result = $read();
        } catch (ShopUnreachable $e) {
            $copy = $this->unpack($this->store()->get($key));

            if (! is_array($copy)) {
                throw $e;
            }

            return [
                'result' => new ApiResult(200, null, $copy['data'], $copy['meta']),
                'offline' => true,
                'cached_at' => $copy['cached_at'],
            ];
        }

        if ($result->ok()) {
            $copy = [
                'data' => $result->data,
                'meta' => $result->meta,
                'cached_at' => now()->toIso8601String(),
            ];

            $this->store()->put($key, $personal ? Crypt::encryptString(json_encode($copy, JSON_THROW_ON_ERROR)) : $copy, now()->addDays(self::KEEP_DAYS));
        }

        return ['result' => $result, 'offline' => false, 'cached_at' => null];
    }

    /** Drops a stored copy, for example the cart after it changed. */
    public function forget(string $key, bool $personal = false): void
    {
        $this->store()->forget($this->key($key, $personal));
    }

    /** Drops every personal copy of the signed-in shopper (on sign-out). */
    public function forgetPersonal(): void
    {
        $account = $this->tokens->account()['uuid'] ?? null;

        if ($account !== null) {
            $this->store()->put($this->generationKey($account), (string) now()->getTimestampMs());
        }
    }

    /**
     * @return array{data: mixed, meta: ?array<string, mixed>, cached_at: string}|null
     */
    private function unpack(mixed $stored): ?array
    {
        if (is_string($stored)) {
            try {
                $stored = json_decode(Crypt::decryptString($stored), true);
            } catch (DecryptException) {
                return null;
            }
        }

        return is_array($stored) ? $stored : null;
    }

    private function key(string $key, bool $personal): string
    {
        if (! $personal) {
            return 'app:public:'.$key;
        }

        $account = $this->tokens->account()['uuid'] ?? 'guest';
        $generation = (string) $this->store()->get($this->generationKey($account), '0');

        return "app:{$account}:{$generation}:{$key}";
    }

    private function generationKey(string $account): string
    {
        return "app:{$account}:generation";
    }

    private function store(): Repository
    {
        return Cache::store('file');
    }
}
