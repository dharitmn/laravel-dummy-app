<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    protected const CACHE_KEY = 'app_settings';

    /**
     * All settings as key => typed value, cached until the next write.
     */
    public function all(): Collection
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            return Setting::query()->get()
                ->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->typedValue()]);
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()->get($key, $default);
    }

    /**
     * Grouped raw models for the settings screens.
     */
    public function grouped(): Collection
    {
        return Setting::query()->orderBy('group')->orderBy('key')->get()->groupBy('group');
    }

    /**
     * @param array<string, mixed> $values key => value
     */
    public function update(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->where('key', $key)->update([
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
            ]);
        }

        Cache::forget(self::CACHE_KEY);

        activity('settings')
            ->causedBy(auth()->user())
            ->withProperties(['keys' => array_keys($values)])
            ->log('updated');
    }
}
