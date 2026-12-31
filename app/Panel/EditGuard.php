<?php

namespace App\Panel;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Eşzamanlı düzenlemede son kaydın sessizce ezilmesini önler.
 *
 * Form açılırken kaydın sürümü ve o sekmeye özgü bir anahtar kaydetme adresine
 * eklenir. Kaydederken sürüm ilerlemişse ve ilerleten bu sekme değilse kayıt durur.
 */
class EditGuard
{
    public static function sign(string $record, string $url): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query([
            'surum' => (int) DB::table('edit_locks')->where('record', $record)->value('version'),
            'oturum' => (string) Str::uuid(),
        ]);
    }

    /** Çakışma varsa kullanıcıya gösterilecek ileti. */
    public static function conflict(string $record): ?string
    {
        $lock = DB::table('edit_locks')->where('record', $record)->first();

        if (! $lock || ! request()->has('surum') || (int) request('surum') === (int) $lock->version || $lock->token === request('oturum')) {
            return null;
        }

        $who = $lock->user_name ?: 'Başka bir kullanıcı';

        return "$who siz bu sayfayı açtıktan sonra kayıt yaptı. Değişikliğiniz kaydedilmedi. Yazdıklarınızı kopyalayıp sayfayı yenileyin.";
    }

    public static function touch(string $record): void
    {
        DB::table('edit_locks')->updateOrInsert(['record' => $record], fn (bool $exists) => [
            'version' => $exists ? DB::raw('version + 1') : 1,
            'token' => is_string(request('oturum')) ? Str::limit(request('oturum'), 40, '') : null,
            'user_name' => Auth::guard('twill_users')->user()?->name,
            'updated_at' => now(),
            ...($exists ? [] : ['created_at' => now()]),
        ]);
    }
}
