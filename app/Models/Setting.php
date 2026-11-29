<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Data "satu halaman" yang diedit admin. Kunci: pengaturan, profil, donasi.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /** @var array<string, array<string, mixed>> */
    private static array $memo = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function ambil(string $key): array
    {
        return self::$memo[$key] ??= static::query()->find($key)?->value ?? [];
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public static function simpan(string $key, array $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        self::$memo[$key] = $value;
    }

    public static function lupakan(): void
    {
        self::$memo = [];
    }
}
