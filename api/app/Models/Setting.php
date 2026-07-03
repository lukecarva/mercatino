<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Get a setting value, with optional default. */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    /** Persist a setting value. */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Load multiple keys at once → ['key' => value, ...] */
    public static function many(array $keys): array
    {
        $rows = static::whereIn('key', $keys)->pluck('value', 'key')->all();
        return array_merge(array_fill_keys($keys, null), $rows);
    }
}
