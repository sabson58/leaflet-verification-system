<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Institution configuration stored in the `settings` table. Values are cached
 * and fall back to the defaults below, so nothing institution-specific is
 * hard-coded in views.
 */
class SettingsService
{
    private const CACHE_KEY = 'app.settings';

    public const DEFAULTS = [
        'institution_name' => 'Federal Institute of Technology',
        'institution_short_name' => 'FIT',
        'institution_logo' => null,
        'institution_address' => '1 University Road, Main Campus',
        'institution_email' => 'registry@institution.edu',
        'institution_phone' => '+234 800 000 0000',
        'institution_website' => 'https://institution.edu',
        'portal_title' => 'Official Leaflet Verification Portal',
        'portal_tagline' => 'Confirm that a leaflet, notice or announcement was genuinely issued by the institution before you act on it.',
        'primary_color' => '#0b2545',
        'accent_color' => '#0ea5e9',
        'reference_prefix' => 'UNI/LEAF',
        'reference_padding' => '6',
        'footer_text' => 'Official verification service. Report suspected fake leaflets to the Registry.',
        'allow_self_approval' => '0',
    ];

    private ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        return $this->loaded = array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOLEAN);
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        $this->flush();
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->get('institution_logo');

        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    /** Absolute filesystem path of the logo (used for PDF rendering). */
    public function logoPath(): ?string
    {
        $path = $this->get('institution_logo');

        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->path($path) : null;
    }
}
