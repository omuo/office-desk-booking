<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'settings.all';

    /** Valor de un parámetro: el guardado en BD o, si no existe, el valor por defecto. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        if (array_key_exists($key, $stored)) {
            return json_decode($stored[$key], true);
        }

        return config("reservas.defaults.$key", $default);
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        Cache::forget(self::CACHE_KEY);
    }

    /** Todos los parámetros con sus valores efectivos. */
    public static function allEffective(): array
    {
        return collect(config('reservas.defaults'))->mapWithKeys(fn ($v, $k) => [$k => static::get($k)])->all();
    }
}
