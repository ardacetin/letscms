<?php

namespace App\Panel;

use Closure;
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
        // Twill adresi HTML gibi kaçışlayarak betiğe yazar; "&" bozulacağı için tek parametre kullanılır.
        return $url.'?acilis='.self::version($record).'.'.Str::uuid();
    }

    public static function version(string $record): int
    {
        return (int) DB::table('edit_locks')->where('record', $record)->value('version');
    }

    /**
     * Denetim ile yazma arasına başka bir kayıt giremez.
     *
     * @template T
     *
     * @param  string|list<string>  $records
     * @param  Closure(): T  $work
     * @return T
     */
    public static function exclusive(string|array $records, Closure $work): mixed
    {
        $records = collect((array) $records)->unique()->sort()->values();

        return DB::transaction(function () use ($records, $work) {
            $table = DB::table('edit_locks');
            $table->clone()->insertOrIgnore($records->map(fn (string $record) => ['record' => $record, 'created_at' => now(), 'updated_at' => now()])->all());
            $table->clone()->whereIn('record', $records)->orderBy('record')->lockForUpdate()->get();

            return $work();
        });
    }

    /** Çakışma varsa kullanıcıya gösterilecek ileti. */
    public static function conflict(string $record): ?string
    {
        $lock = DB::table('edit_locks')->where('record', $record)->first();

        [$version, $token] = self::opened();

        if (! $lock || $version === null || $version === (int) $lock->version || $lock->token === $token) {
            return null;
        }

        $who = $lock->user_name ?: __('Başka bir kullanıcı');

        return __(':who siz bu sayfayı açtıktan sonra kayıt yaptı. Değişikliğiniz kaydedilmedi. Yazdıklarınızı kopyalayıp sayfayı yenileyin.', ['who' => $who]);
    }

    public static function touch(string $record): void
    {
        DB::table('edit_locks')->updateOrInsert(['record' => $record], fn (bool $exists) => [
            'version' => $exists ? DB::raw('version + 1') : 1,
            'token' => self::opened()[1],
            'user_name' => Auth::guard('twill_users')->user()?->name,
            'updated_at' => now(),
            ...($exists ? [] : ['created_at' => now()]),
        ]);
    }

    /** Bu kayıtların şu an açık olan bütün formları eskimiş sayılır. @param list<string> $records */
    public static function expire(array $records): void
    {
        foreach (array_chunk($records, 500) as $chunk) {
            DB::table('edit_locks')->insertOrIgnore(array_map(fn (string $record) => ['record' => $record, 'created_at' => now(), 'updated_at' => now()], $chunk));
            DB::table('edit_locks')->whereIn('record', $chunk)->update([
                'version' => DB::raw('version + 1'), 'token' => null, 'user_name' => Auth::guard('twill_users')->user()?->name, 'updated_at' => now(),
            ]);
        }
    }

    /** @return array{int|null, string|null} form açılırkenki sürüm ve sekmenin anahtarı */
    private static function opened(): array
    {
        $opened = request()->query('acilis');

        return is_string($opened) && preg_match('/^(\d+)\.([0-9a-f-]{36})$/', $opened, $match) ? [(int) $match[1], $match[2]] : [null, null];
    }
}
