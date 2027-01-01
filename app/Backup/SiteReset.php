<?php

namespace App\Backup;

use App\Panel\EditGuard;
use App\Settings\Installer;
use App\Settings\SectionRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Siteyi ilk kurulduğu güne döndürür. Hesaplar, geçmiş, çerez tercihi kayıtları, yedekler ve sunucu
 * ayarları (.env) kalır. Önce yedek alınır; yedek alınamazsa hiçbir şey silinmez.
 */
class SiteReset
{
    /** Yedeğe girmeyen ama sıfırlamada silinen kayıtlar. Bunlar geri gelmez. */
    public const ALSO = ['form_entries', 'setting_secrets', 'api_keys', 'webhook_deliveries', 'assistant_usage', 'missing_pages'];

    /** @param list<string> $directories içi boşaltılan dizinler */
    public function __construct(
        private readonly Backups $backups,
        private readonly Installer $installer,
        private readonly SectionRegistry $sections,
        private readonly array $directories,
    ) {}

    /** @return string sıfırlamadan önce alınan yedeğin adı */
    public function run(bool $media): string
    {
        return $this->backups->before('sifirlama', $media, function () {
            $records = collect(['pages', 'articles', 'forms', 'redirects'])
                ->flatMap(fn (string $module) => DB::table($module)->pluck('id')->map(fn (int $id) => "$module:$id"))
                ->merge(array_map(fn (string $key) => "ayar:$key", array_keys($this->sections->all())))->all();

            DB::statement('SET FOREIGN_KEY_CHECKS = 0');

            try {
                // Yarıda kesilirse site eski hâliyle kalır. TRUNCATE işlemi kapatacağı için kullanılmaz.
                DB::transaction(function () use ($records) {
                    foreach ([...Contents::TABLES, ...self::ALSO] as $table) {
                        DB::table($table)->delete();
                    }

                    $this->installer->run();
                    EditGuard::expire($records);
                });
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }

            // Kayıtlar gittikten sonra; dosya silme yarıda kalırsa site yine tutarlıdır.
            foreach ($this->directories as $directory) {
                is_dir($directory) && File::cleanDirectory($directory);
            }

            Cache::flush();
        });
    }
}
