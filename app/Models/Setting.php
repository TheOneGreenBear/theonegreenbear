<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Editable site copy and switches, stored as key => JSON value and cached as one map.
 * Defaults live in config/site.php under "defaults", so a fresh install still reads well.
 */
class Setting extends Model
{
    private const CACHE_KEY = 'site_settings';

    protected $table = 'site_settings';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        // pluck() applies the json cast, so stored values arrive decoded. A saved empty string stays
        // empty (the owner cleared it on purpose); only never-saved keys fall back.
        if (isset($stored[$key])) {
            return $stored[$key];
        }

        return $default ?? self::defaultFor($key);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** @param  array<string, mixed>  $values */
    public static function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** Defaults are keyed by the full dotted name, so read the array directly (config() would treat the dots as nesting). */
    public static function defaultFor(string $key): mixed
    {
        return config('site.defaults', [])[$key] ?? null;
    }
}
