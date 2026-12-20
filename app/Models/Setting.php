<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'klg_autos.settings.all';

    protected $fillable = ['key', 'value', 'group'];

    /**
     * Load all settings into an associative array, cached until updated.
     *
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return self::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get a setting value by key with fallback default value.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();

        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        return $all[$key];
    }

    /**
     * Get a JSON-encoded array setting.
     *
     * @return array<int|string, mixed>
     */
    public static function getArray(string $key, array $default = []): array
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * Get a boolean setting.
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /**
     * Set a setting value by key and invalidate cache.
     */
    public static function set(string $key, mixed $value, ?string $group = null): self
    {
        $stored = is_array($value)
            ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : (is_bool($value) ? ($value ? 'true' : 'false') : ($value === null ? null : (string) $value));

        $attributes = ['value' => $stored];
        if ($group !== null) {
            $attributes['group'] = $group;
        }

        $setting = self::updateOrCreate(['key' => $key], $attributes);
        self::clearCache();

        return $setting;
    }

    /**
     * Clear the cached settings map.
     */
    public static function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // Ignore cache driver issues during early bootstrap/teardown
        }
    }
}
