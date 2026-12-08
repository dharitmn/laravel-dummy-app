<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    /**
     * Cached as a plain array: config/cache.php sets serializable_classes to false, so a
     * cached object (such as a Collection) would come back as __PHP_Incomplete_Class from
     * the database or file store. The key changed from "app_settings" when this was
     * fixed, so entries written by the old code are never read.
     */
    protected const CACHE_KEY = 'app_settings.v2';

    /**
     * All settings as key => typed value, cached until the next write.
     */
    public function all(): Collection
    {
        return collect(Cache::rememberForever(self::CACHE_KEY, function () {
            return Setting::query()->get()
                ->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->typedValue()])
                ->all();
        }));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()->get($key, $default);
    }

    /**
     * Forget the cached settings, for example after a migration adds new keys.
     */
    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Setting groups of retired features. Their rows stay in the database but are not
     * shown or editable (the CRM projects group, decision D12).
     */
    public const RETIRED_GROUPS = ['projects'];

    /**
     * Grouped raw models for the settings screens.
     */
    public function grouped(): Collection
    {
        return Setting::query()
            ->whereNotIn('group', self::RETIRED_GROUPS)
            ->orderBy('group')->orderBy('key')->get()->groupBy('group');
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

        $this->flush();

        activity('settings')
            ->causedBy(auth()->user())
            ->withProperties(['keys' => array_keys($values)])
            ->log('updated');
    }
}
