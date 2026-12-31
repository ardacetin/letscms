<?php

namespace App\Site;

use Illuminate\Support\Facades\File;

/**
 * Panelden açılabilen diller. Yeni dil eklemek için lang/<kod>/site.php ve
 * lang/<kod>/validation.php dosyalarını yazmak yeterlidir; dil panelde kendiliğinden çıkar.
 */
class Languages
{
    /** @var array<string, string>|null */
    private static ?array $available = null;

    /** @return array<string, string> kod => dilin kendi adı */
    public static function available(): array
    {
        return self::$available ??= collect(File::directories(lang_path()))->map(basename(...))
            ->filter(fn (string $code) => is_file(lang_path("$code/site.php")))
            ->mapWithKeys(fn (string $code) => [$code => trans('site.language_name', [], $code)])
            ->sort()->all();
    }

    /** @return array<string, string> arayüz metninin bütün dillerdeki karşılığı */
    public static function copy(string $key): array
    {
        return collect(self::available())->map(fn (string $name, string $code) => trans($key, [], $code))->all();
    }
}
