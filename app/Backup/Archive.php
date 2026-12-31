<?php

namespace App\Backup;

use Carbon\CarbonImmutable;
use Generator;
use ZipArchive;

/**
 * Yedek dosyası: imzalı bir özet (yedek.json), tablo başına bir satır listesi ve medya.
 * İmza APP_KEY ile atılır; başka kurulumun veya değiştirilmiş bir dosya açılmaz.
 */
class Archive
{
    public const TYPE = 'site-yedegi';

    /** Dosya düzeni eski yedeği yanlış okutacak biçimde değişirse artırılır. */
    public const SCHEMA = 1;

    private function __construct(private readonly ZipArchive $zip, public readonly array $summary) {}

    public static function open(string $path): self
    {
        self::requireZip();
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new BackupFailed(__('Dosya açılamadı; yedek değil veya eksik yüklenmiş.'));
        }

        $json = (string) $zip->getFromName('yedek.json', 1 << 20);

        if ($json === '' || ! hash_equals(self::sign($json), (string) $zip->getFromName('imza.txt', 100))) {
            throw new BackupFailed(__('Bu dosya bu kurulumda alınmış bir yedek değil veya sonradan değiştirilmiş.'));
        }

        $summary = json_decode($json, true);

        if (($summary['tur'] ?? null) !== self::TYPE || ($summary['sema'] ?? null) !== self::SCHEMA || $summary['site'] !== config('site.key')) {
            throw new BackupFailed(__('Bu yedek bu siteye veya bu sürüme ait değil.'));
        }

        return new self($zip, $summary);
    }

    public static function requireZip(): void
    {
        class_exists(ZipArchive::class) || throw new BackupFailed(__('Yedek için hosting panelinden PHP\'nin zip eklentisini açın.'));
    }

    public static function sign(string $summary): string
    {
        return hash_hmac('sha256', 'yedek|'.$summary, (string) config('app.key'));
    }

    public function date(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->summary['tarih']);
    }

    public function reason(): string
    {
        return $this->summary['neden'];
    }

    public function hasMedia(): bool
    {
        return $this->summary['dosyalar'] !== null;
    }

    public function rows(string $table): int
    {
        return $this->summary['tablolar'][$table]['satir'] ?? 0;
    }

    /** Tabloları değişen bir sürümün yedeği satırları yanlış yere yazabilir. */
    public function fits(): bool
    {
        return $this->summary['yapi'] === Contents::structure();
    }

    /** Hiçbir şey yazılmadan önce bütün tablo dosyalarının sağlam olduğuna bakılır. */
    public function verify(): void
    {
        foreach ($this->summary['tablolar'] as $table => $entry) {
            if (! in_array($table, Contents::TABLES, true) || $this->hash("veri/$table.jsonl") !== $entry['ozet']) {
                throw self::damaged();
            }
        }

        if ($this->hasMedia() && $this->hash('dosyalar.json') !== $this->summary['dosyalar']['ozet']) {
            throw self::damaged();
        }
    }

    /** @return Generator<int, array<string, mixed>> */
    public function records(string $table): Generator
    {
        $stream = $this->stream("veri/$table.jsonl");

        while (($line = fgets($stream)) !== false) {
            yield json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        }

        fclose($stream);
    }

    /** @return array<string, string> yol => özet */
    public function media(): array
    {
        return $this->hasMedia() ? json_decode((string) $this->zip->getFromName('dosyalar.json'), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    /** Dosya önce yanına yazılır; yarım veya bozuk dosya asıl adın yerine geçmez. */
    public function extract(string $path, string $hash, string $target): void
    {
        Contents::safe($path) || throw self::damaged();
        is_dir(dirname($target)) || @mkdir(dirname($target), 0755, true);
        $part = $target.'.yukleniyor';
        $stream = $this->stream('medya/'.$path);
        $written = @file_put_contents($part, $stream);
        fclose($stream);

        if ($written === false || hash_file('sha256', $part) !== $hash || ! rename($part, $target)) {
            @unlink($part);

            throw $written === false ? new BackupFailed(__('Medya dizinine yazılamıyor. Disk alanını ve dizin izinlerini denetleyin.')) : self::damaged();
        }
    }

    private function hash(string $name): string
    {
        $context = hash_init('sha256');
        $stream = $this->stream($name);
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }

    /** @return resource */
    private function stream(string $name): mixed
    {
        return $this->zip->getStream($name) ?: throw self::damaged();
    }

    private static function damaged(): BackupFailed
    {
        return new BackupFailed(__('Yedek dosyası bozuk. Hiçbir içerik değiştirilmedi.'));
    }
}
