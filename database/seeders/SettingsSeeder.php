<?php

namespace Database\Seeders;

use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'app.name', 'value' => config('app.name'), 'group' => 'general', 'type' => 'string'],
            ['key' => 'app.timezone', 'value' => 'UTC', 'group' => 'general', 'type' => 'string'],
            ['key' => 'app.currency', 'value' => 'USD', 'group' => 'general', 'type' => 'string'],
            ['key' => 'notifications.email_enabled', 'value' => '1', 'group' => 'notifications', 'type' => 'boolean'],
            ['key' => 'notifications.push_enabled', 'value' => '1', 'group' => 'notifications', 'type' => 'boolean'],
            ['key' => 'projects.default_priority', 'value' => 'medium', 'group' => 'projects', 'type' => 'string'],
        ];

        foreach ($defaults as $setting) {
            Setting::query()->firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
