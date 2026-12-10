<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $value = static::query()
                ->where('key', $key)
                ->value('value');
        } catch (\Throwable) {
            // DB belum dimigrasi / tidak tersedia (mis. halaman publik
            // sebelum setup awal) — tampilkan nilai default.
            return $default;
        }

        return $value ?? $default;
    }

    public static function setValue(string $key, ?string $value): Setting
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
