<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /** Inserts defaults only for keys that do not exist yet (never overwrites admin changes). */
    public function run(): void
    {
        foreach (SettingsService::DEFAULTS as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        app(SettingsService::class)->flush();
    }
}
