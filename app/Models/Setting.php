<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = ['value' => 'array'];

    private static array $cache = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (app()->runningUnitTests() || ! array_key_exists($key, self::$cache)) {
            self::$cache[$key] = static::query()->find($key)?->value;
        }

        return self::$cache[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        unset(self::$cache[$key]);
    }
}
