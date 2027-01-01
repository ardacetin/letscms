<?php

namespace App\Backup;

use App\Panel\EditGuard;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Site\Release;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Pdo\Mysql;
use Throwable;
use ZipArchive;

/**
 * Panelden alınan yedekler. Süreç işlevleri ve mysqldump kimi hostinglerde kapalı olduğu için
 * bütün iş PHP içinde yapılır. Dosyalar web'den erişilemeyen depolama dizinindedir.
 */
class Backups
{
    public const REASONS = ['elle' => 'Elle alındı', 'otomatik' => 'Otomatik', 'once' => 'Geri yüklemeden önce', 'yuklenen' => 'Bilgisayardan yüklendi', 'aktarim' => 'WordPress aktarımından önce', 'sifirlama' => 'Site sıfırlanmadan önce'];

    /** Daha büyük medya bir web isteğinde güvenle paketlenemez. */
    private const MEDIA_LIMIT = 2 * 1024 ** 3;

    private const BATCH_BYTES = 1024 ** 2;

    public function __construct(private readonly string $directory, private readonly Settings $settings, private readonly SectionRegistry $sections) {}

    /** @return array<string, Archive|string> ad => yedek veya neden okunamadığı; en yeni önce */
    public function all(): array
    {
        $found = [];

        foreach ($this->names() as $name) {
            try {
                $found[$name] = Archive::open($this->path($name));
            } catch (BackupFailed $problem) {
                $found[$name] = $problem->getMessage();
            }
        }

        return $found;
    }

    /** Dosya yöneticisiyle bu dizine konan yedek de listede görünür. */
    public function path(string $name): string
    {
        $path = $this->directory.'/'.$name.'.zip';
        abort_unless(preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,80}$/', $name) && is_file($path), 404);

        return $path;
    }

    public function create(string $reason, bool $media): string
    {
        return $this->alone(fn () => $this->write($reason, $media));
    }

    /** Yedek alınıp doğrulanmadan iş başlamaz; ikisi aynı kilidin içindedir. */
    public function before(string $reason, bool $media, callable $work): string
    {
        return $this->alone(function () use ($reason, $media, $work) {
            $name = $this->write($reason, $media);
            $work();

            return $name;
        });
    }

    public function import(string $file): string
    {
        $archive = Archive::open($file);
        $archive->verify();
        $name = $this->name($archive->date()->getTimestamp(), 'yuklenen');
        $this->prepare();
        File::copy($file, $this->directory.'/'.$name.'.zip') || throw $this->unwritable();
        @chmod($this->directory.'/'.$name.'.zip', 0600);

        return $name;
    }

    public function delete(string $name): void
    {
        File::delete($this->path($name));
    }

    /**
     * Önce şimdiki içeriğin yedeği alınır. Medya yalnızca eklenir, silinmez. Tablolar tek işlemde
     * değişir: yarıda kesilirse site eski içeriğiyle kalır, ziyaretçi boş sayfa görmez.
     *
     * @return string geri dönmek için alınan yedeğin adı
     */
    public function restore(string $name, bool $media): string
    {
        return $this->alone(function () use ($name, $media) {
            $archive = Archive::open($this->path($name));
            $archive->fits() || throw new BackupFailed(__('Yedek başka bir uygulama sürümünde (:version) alınmış ve veritabanı yapısı farklı. Önce o sürümü kurun.', ['version' => $archive->summary['surum']]));
            $archive->verify();
            $before = $this->write('once', false);

            foreach ($media ? $archive->media() : [] as $path => $hash) {
                $target = Contents::mediaRoot().'/'.$path;

                if (! is_file($target) || hash_file('sha256', $target) !== $hash) {
                    $archive->extract($path, $hash, $target);
                }
            }

            $this->replaceTables($archive);

            return $before;
        });
    }

    /** Otomatik ve geri yükleme öncesi yedeklerin eskileri silinir; elle alınan ve yüklenen kalır. */
    public function prune(): void
    {
        $keep = (int) $this->settings->live('yedekleme')['keep'];

        foreach (['otomatik', 'once'] as $reason) {
            foreach (array_slice($this->taken($reason), $keep) as $name) {
                File::delete($this->directory.'/'.$name.'.zip');
            }
        }
    }

    public function newest(string $reason): ?int
    {
        $name = $this->taken($reason)[0] ?? null;

        return $name === null ? null : (int) filemtime($this->directory.'/'.$name.'.zip');
    }

    /** Bu kurulumun kendi aldıkları; dosya yöneticisiyle konan indirilmiş yedek sayılmaz. @return list<string> */
    private function taken(string $reason): array
    {
        return array_values(array_filter($this->names(), fn (string $name) => str_starts_with($name, 'yedek-') && str_ends_with($name, '-'.$reason)));
    }

    /** @return list<string> */
    private function names(): array
    {
        $files = File::glob($this->directory.'/*.zip');
        $times = array_combine($files, array_map(filemtime(...), $files));
        uksort($times, fn (string $a, string $b) => [$times[$b], $b] <=> [$times[$a], $a]);

        return array_map(fn (string $file) => basename($file, '.zip'), array_keys($times));
    }

    private function write(string $reason, bool $media): string
    {
        Archive::requireZip();
        $size = $media ? Contents::mediaSize() : 0;

        if ($size > self::MEDIA_LIMIT) {
            throw new BackupFailed(__('Medya dosyaları 2 GB sınırını aşıyor. Yedeği medyasız alın; medyayı hosting panelinden yedekleyin.'));
        }

        $this->prepare();
        $free = function_exists('disk_free_space') ? @disk_free_space($this->directory) : false;

        if ($free !== false && $free < $size + 50 * 1024 ** 2) {
            throw new BackupFailed(__('Sunucuda yedek için yeterli boş alan yok. Eski yedekleri indirip silin.'));
        }

        $name = $this->name(now()->getTimestamp(), $reason);
        $work = $this->directory.'/.'.$name;
        File::makeDirectory($work, 0700);

        try {
            $this->pack($work, $reason, $media);
            @chmod($work.'/yedek.zip', 0600);
            rename($work.'/yedek.zip', $this->directory.'/'.$name.'.zip') || throw $this->unwritable();
        } finally {
            File::deleteDirectory($work);
        }

        return $name;
    }

    private function pack(string $work, string $reason, bool $media): void
    {
        $zip = new ZipArchive;
        $zip->open($work.'/yedek.zip', ZipArchive::CREATE | ZipArchive::EXCL) === true || throw $this->unwritable();
        $summary = [
            'tur' => Archive::TYPE, 'sema' => Archive::SCHEMA, 'site' => config('site.key'), 'surum' => Release::current(),
            'tarih' => now()->toIso8601String(), 'neden' => $reason, 'yapi' => Contents::structure(),
            'tablolar' => $this->export($work), 'dosyalar' => null,
        ];

        foreach (array_keys($summary['tablolar']) as $table) {
            $zip->addFile("$work/$table.jsonl", "veri/$table.jsonl");
        }

        if ($media) {
            $files = [];

            foreach (Contents::media() as $path => $file) {
                $files[$path] = hash_file('sha256', $file->getPathname());
                $zip->addFile($file->getPathname(), 'medya/'.$path);
                // Görsel ve belgeler zaten sıkıştırılmıştır.
                $zip->setCompressionName('medya/'.$path, ZipArchive::CM_STORE);
            }

            $json = json_encode((object) $files, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $zip->addFromString('dosyalar.json', $json);
            $summary['dosyalar'] = ['adet' => count($files), 'ozet' => hash('sha256', $json)];
        }

        $json = json_encode($summary, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $zip->addFromString('yedek.json', $json);
        $zip->addFromString('imza.txt', Archive::sign($json));
        $zip->close() || throw $this->unwritable();

        // Yazılan dosya açılıp okunmadan başarılı sayılmaz.
        Archive::open($work.'/yedek.zip')->verify();
    }

    /** @return array<string, array{satir: int, ozet: string}> */
    private function export(string $work): array
    {
        $pdo = DB::connection()->getPdo();

        // Bütün tablolar aynı andaki hâliyle okunur; satırlar belleğe toplanmaz.
        return DB::transaction(function () use ($work, $pdo) {
            $tables = [];
            $pdo->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, false);

            try {
                foreach (Contents::TABLES as $table) {
                    $file = fopen("$work/$table.jsonl", 'wb') ?: throw $this->unwritable();
                    $context = hash_init('sha256');
                    $count = 0;

                    foreach (DB::table($table)->cursor() as $row) {
                        $line = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
                        fwrite($file, $line) === strlen($line) || throw $this->unwritable();
                        hash_update($context, $line);
                        $count++;
                    }

                    fclose($file);
                    $tables[$table] = ['satir' => $count, 'ozet' => hash_final($context)];
                }
            } finally {
                $pdo->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, true);
            }

            return $tables;
        });
    }

    private function replaceTables(Archive $archive): void
    {
        $users = DB::table(config('twill.users_table', 'twill_users'))->pluck('id')->flip();

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            DB::transaction(function () use ($archive, $users) {
                foreach (array_keys($archive->summary['tablolar']) as $table) {
                    DB::table($table)->delete();
                    $columns = array_flip(Schema::getColumnListing($table));
                    [$batch, $bytes] = [[], 0];

                    foreach ($archive->records($table) as $row) {
                        array_diff_key($row, $columns) === [] || throw new BackupFailed(__('Yedek dosyası bozuk. Hiçbir içerik değiştirilmedi.'));

                        // Sonradan silinen kullanıcının eski kayıtları sahipsiz kalır.
                        if (isset($row['user_id']) && ! $users->has($row['user_id'])) {
                            $row['user_id'] = null;
                        }

                        $batch[] = $row;
                        $bytes += array_sum(array_map(fn (mixed $value) => strlen((string) $value), $row));

                        if (count($batch) === 100 || $bytes > self::BATCH_BYTES) {
                            DB::table($table)->insert($batch);
                            [$batch, $bytes] = [[], 0];
                        }
                    }

                    $batch === [] || DB::table($table)->insert($batch);
                }

                $this->expireOpenForms();
            });
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /** Geri yüklemeden önce açılmış bir form kaydedilirse yüklenen içeriği sessizce ezmesin. */
    private function expireOpenForms(): void
    {
        $records = collect(['pages', 'articles', 'forms', 'redirects'])
            ->flatMap(fn (string $module) => DB::table($module)->pluck('id')->map(fn (int $id) => "$module:$id"))
            ->merge(array_map(fn (string $key) => "ayar:$key", array_keys($this->sections->all())));

        EditGuard::expire($records->all());
    }

    private function name(int $time, string $reason): string
    {
        return 'yedek-'.gmdate('Ymd-His', $time).'-'.Str::lower(Str::random(6)).'-'.$reason;
    }

    private function prepare(): void
    {
        is_dir($this->directory) || @mkdir($this->directory, 0700, true);
        is_dir($this->directory) && is_writable($this->directory) || throw $this->unwritable();

        // Sunucunun yarıda kestiği işlerden kalanlar.
        foreach (File::glob($this->directory.'/.yedek-*') as $left) {
            if (filemtime($left) < time() - 86400) {
                File::deleteDirectory($left);
            }
        }
    }

    /**
     * Aynı anda iki yedek veya geri yükleme çalışmaz. Kilit süreç ölünce kendiliğinden kalkar.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private function alone(callable $work): mixed
    {
        $this->prepare();
        $lock = @fopen($this->directory.'/.kilit', 'c') ?: throw $this->unwritable();

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new BackupFailed(__('Başka bir yedek işlemi sürüyor. Birkaç dakika sonra yeniden deneyin.'));
        }

        // Tarayıcı kapansa da iş tamamlanır.
        ignore_user_abort(true);
        function_exists('set_time_limit') && @set_time_limit(0);

        try {
            return $work();
        } catch (BackupFailed $problem) {
            throw $problem;
        } catch (Throwable $problem) {
            report($problem);

            throw new BackupFailed(__('İşlem tamamlanamadı; site içeriği değişmedi. Ayrıntı sunucu günlüğünde.'), previous: $problem);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function unwritable(): BackupFailed
    {
        return new BackupFailed(__('Yedek dizinine yazılamıyor. Disk alanını ve storage/app izinlerini denetleyin.'));
    }
}
