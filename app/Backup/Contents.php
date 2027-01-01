<?php

namespace App\Backup;

use App\Install\Installation;
use FilesystemIterator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/** Panel yedeğine neyin girdiği. */
class Contents
{
    /** İçerik ve ayarlar. Geri yüklemede bütün satırları yedektekiyle değişir. */
    public const TABLES = [
        'pages', 'page_translations', 'page_slugs', 'page_revisions',
        'articles', 'article_translations', 'article_slugs', 'article_revisions',
        'types', 'type_revisions', 'entries', 'entry_translations', 'entry_slugs', 'entry_revisions', 'terms', 'term_translations', 'term_slugs',
        'forms', 'form_revisions', 'redirects', 'redirect_revisions',
        'setting_sections', 'setting_versions', 'design_presets', 'search_texts',
        'twill_blocks', 'twill_medias', 'twill_mediables', 'twill_files', 'twill_fileables',
        'twill_related', 'twill_features', 'twill_tags', 'twill_tagged', 'twill_settings', 'twill_setting_translations', 'app_settings',
        // Aktarılan kayıtların karşılıkları; aktarımdan önceki yedek geri yüklenince yeniden aktarılabilir.
        'wordpress_imports', 'wordpress_records',
        // Eski sürümlerin ayar tabloları; kod geri alınınca okunur.
        'site_settings', 'menus',
    ];

    /**
     * Yedeğe girmeyen ve geri yüklemede değişmeyen tablolar. Hesaplar ve gizli değerler dosyayla
     * dışarı çıkmaz, eski bir yedek kapatılmış hesabı geri açmaz; kayıtlar ise geçmişi anlatır.
     */
    public const EXCLUDED = [
        'twill_users', 'twill_password_resets', 'two_factor_logins', 'api_keys', 'setting_secrets',
        'setting_logs', 'activity_log', 'consent_records', 'form_entries', 'assistant_usage', 'webhook_deliveries',
        'edit_locks', 'missing_pages', 'migrations',
    ];

    /**
     * Çalışan sürümün tablo yapısı. Veritabanına değil koda bakılır: güncelleme bozulup eski sürüme
     * dönüldüğünde, o sürümde alınan yedek yeniden yüklenebilir.
     *
     * @return list<string>
     */
    public static function structure(): array
    {
        $migrations = app(Installation::class)->migrations();
        sort($migrations);

        return $migrations;
    }

    /** Panelde açılan bütün kayıtlar: "pages:5" gibi düzenleme anahtarları. @return Collection<int, string> */
    public static function records(): Collection
    {
        return collect(['pages', 'articles', 'types', 'entries', 'terms', 'forms', 'redirects'])
            ->flatMap(fn (string $module) => DB::table($module)->pluck('id')->map(fn (int $id) => "$module:$id"));
    }

    public static function mediaRoot(): string
    {
        return rtrim((string) config('filesystems.disks.twill_media_library.root'), '/');
    }

    /** @return iterable<string, SplFileInfo> köke göre yol => dosya */
    public static function media(): iterable
    {
        $root = self::mediaRoot();

        if (! is_dir($root)) {
            return;
        }

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = substr($file->getPathname(), strlen($root) + 1);

            if ($file->isFile() && ! $file->isLink() && self::safe($path)) {
                yield $path => $file;
            }
        }
    }

    public static function mediaSize(): int
    {
        $size = 0;

        foreach (self::media() as $file) {
            $size += $file->getSize();
        }

        return $size;
    }

    /** Medya dizininin dışına çıkan, gizli veya çalıştırılabilir dosya yazılmaz. */
    public static function safe(string $path): bool
    {
        return $path !== '' && ! preg_match('#(^|/)\.|[\\\\\x00-\x1f]|^/|//|\.(php\d*|phtml|phar|cgi|pl|py|sh|htaccess)$#i', $path);
    }
}
