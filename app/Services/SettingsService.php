<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads and writes application settings persisted in the `system_settings` table.
 * Values are cached for the request lifetime and in the cache store, and the cache
 * is flushed on every write.
 */
class SettingsService
{
    public const CACHE_KEY = 'societycare.system_settings';

    public const DUPLICATE_STRICT = 'strict_block';

    public const DUPLICATE_ALLOW = 'allow_with_tracking';

    /** Defaults: key => [value, type, group]. Also used by EssentialSetupSeeder. */
    public const DEFAULTS = [
        'society_name' => ['SocietyCare Residency', 'string', 'general'],
        'society_address' => ['', 'string', 'general'],
        'contact_email' => ['', 'string', 'general'],
        'contact_phone' => ['', 'string', 'general'],
        'tracking_prefix' => ['SC', 'string', 'complaints'],
        'duplicate_policy' => [self::DUPLICATE_STRICT, 'string', 'complaints'],
        'duplicate_match_scope' => ['user_or_unit', 'string', 'complaints'],
        'max_attachments' => ['4', 'integer', 'complaints'],
        'max_attachment_kb' => ['5120', 'integer', 'complaints'],
        'allow_registration' => ['1', 'boolean', 'access'],
        'default_locale' => ['en', 'string', 'localization'],
        'email_notifications' => ['1', 'boolean', 'notifications'],
    ];

    protected ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $defaults = array_map(fn ($d) => $this->cast($d[0], $d[1]), self::DEFAULTS);

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('system_settings')) {
                    return [];
                }

                return SystemSetting::all()
                    ->mapWithKeys(fn (SystemSetting $s) => [$s->key => $s->typedValue()])
                    ->all();
            });
        } catch (Throwable) {
            $stored = [];
        }

        return $this->loaded = array_merge($defaults, $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        [, $type, $group] = self::DEFAULTS[$key] ?? [null, 'string', 'general'];

        $stored = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value),
            default => (string) $value,
        };

        SystemSetting::updateOrCreate(['key' => $key], ['value' => $stored, 'type' => $type, 'group' => $group]);

        $this->flush();
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function duplicatesAllowedGlobally(): bool
    {
        return $this->get('duplicate_policy') === self::DUPLICATE_ALLOW;
    }

    protected function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            default => $value,
        };
    }
}
