<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'type'];

    /**
     * Read a setting (cached). Supports dot-notation-ish "group.key" style keys,
     * but the canonical key is stored flat, e.g. "hero.headline".
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $values = Cache::rememberForever('settings.all', function () {
            // Settings can be read very early in the request lifecycle, before
            // the schema exists (fresh install, `migrate`, test bootstrap). Fall
            // back to an empty set instead of failing the whole request.
            try {
                return static::query()->pluck('value', 'key')->toArray();
            } catch (\Illuminate\Database\QueryException) {
                return [];
            }
        });

        if (! array_key_exists($key, $values)) {
            return $default;
        }

        return $values[$key] ?? $default;
    }

    public static function set(string $key, mixed $value, string $type = 'string', string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : $value), 'type' => $type, 'group' => $group]
        );

        Cache::forget('settings.all');
    }

    public static function allCached(): array
    {
        return Cache::rememberForever('settings.all', function () {
            return static::query()->pluck('value', 'key')->toArray();
        });
    }
}
