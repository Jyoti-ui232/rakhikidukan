<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::remember($key)?->value ?? $default;
    }

    public static function has(string $key): bool
    {
        return static::remember($key) !== null;
    }

    public static function getScalar(string $key, mixed $default = null): mixed
    {
        $value = static::getValue($key, null);

        if (! is_array($value) || ! array_key_exists('v', $value)) {
            return $default;
        }

        return $value['v'];
    }

    public static function putScalar(string $key, mixed $value, string $group = 'general'): self
    {
        return static::putValue($key, ['v' => $value], $group);
    }

    public static function putValue(string $key, mixed $value, string $group = 'general'): self
    {
        $row = static::query()->updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => $value],
        );
        Cache::forget('setting:'.$key);

        return $row;
    }

    private static function remember(string $key): ?self
    {
        $row = Cache::remember('setting:'.$key, 60, function () use ($key) {
            return static::query()->where('key', $key)->first() ?? false;
        });

        return $row instanceof self ? $row : null;
    }
}
