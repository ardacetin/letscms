<?php

namespace App\Settings;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Panelden girilen dış servis parolaları. APP_KEY ile şifrelenir; değer hiçbir ekrana dönmez. */
class Secrets
{
    public static function store(string $section, string $field, string $value): int
    {
        return DB::table('setting_secrets')->insertGetId([
            'section' => $section, 'field' => $field, 'value' => Crypt::encryptString($value),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function reveal(?int $id): ?string
    {
        $value = $id === null ? null : DB::table('setting_secrets')->where('id', $id)->value('value');

        try {
            return $value === null ? null : Crypt::decryptString($value);
        } catch (DecryptException) {
            // APP_KEY değişmiş olabilir; değer yeniden girilmelidir.
            return null;
        }
    }

    public static function exists(?int $id): bool
    {
        return $id !== null && DB::table('setting_secrets')->where('id', $id)->exists();
    }

    public static function mask(?int $id): string
    {
        $value = self::reveal($id);

        return $value === null ? (self::exists($id) ? __('okunamıyor') : __('silindi')) : (mb_strlen($value) >= 12 ? '••••••'.mb_substr($value, -2) : '••••••');
    }

    /** Silinen parola yayında, taslakta ve eski sürümlerde de kullanılamaz. */
    public static function forget(string $section, string $field): void
    {
        DB::table('setting_secrets')->where(['section' => $section, 'field' => $field])->delete();
    }
}
