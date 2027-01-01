<?php

namespace App\WordPress;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Aktarılacak dosyaların durduğu özel dizin. Dosyalar panelden yüklenir veya hosting dosya
 * yöneticisiyle buraya konur: WordPress'in verdiği XML ve istenirse "uploads" dizininin ZIP'i.
 */
class Files
{
    /** @var array<string, int> açık duran arşivlerin adı ve boyutu */
    private array $opened = [];

    /** @var list<ZipArchive> */
    private array $zips = [];

    public function __construct(private readonly string $directory) {}

    /** @return array<string, int> ad => boyut */
    public function exports(): array
    {
        return $this->sizes('xml');
    }

    /** @return array<string, int> */
    public function archives(): array
    {
        return $this->sizes('zip');
    }

    public function path(string $name): string
    {
        $path = $this->directory.'/'.$name;
        abort_unless(preg_match('/^[\pL\pN][\pL\pN ._()-]{0,150}\.(xml|zip)$/iu', $name) && is_file($path) && ! is_link($path), 404);

        return $path;
    }

    /** ZIP içinden çıkan XML'ler de listeye girer (WordPress.com dışa aktarımı böyle verir). */
    public function add(string $file, string $name): void
    {
        $extension = Str::lower(pathinfo($name, PATHINFO_EXTENSION));
        $base = Str::limit(Str::slug(pathinfo($name, PATHINFO_FILENAME)), 80, '') ?: 'wordpress';
        $this->prepare();

        if ($extension === 'zip' && ($exports = $this->inside($file)) !== []) {
            $zip = $this->open($file);

            foreach ($exports as $index => $entry) {
                $this->write($zip->getStream($entry), $this->free($base.($index ? '-'.($index + 1) : ''), 'xml'));
            }

            $zip->close();

            return;
        }

        $this->write(fopen($file, 'r'), $this->free($base, $extension === 'zip' ? 'zip' : 'xml'));
    }

    public function delete(string $name): void
    {
        File::delete($this->path($name));
    }

    public function clear(): void
    {
        File::deleteDirectory($this->directory);
    }

    /** Aynı anda iki adım çalışmaz. Süreç ölürse işletim sistemi kilidi bırakır. */
    public function alone(Closure $work): mixed
    {
        $this->prepare();
        $lock = fopen($this->directory.'/.kilit', 'c') ?: throw self::unwritable();

        try {
            return flock($lock, LOCK_EX | LOCK_NB) ? $work() : null;
        } finally {
            fclose($lock);
        }
    }

    /** XML'de geçersiz olan denetim karakterleri WordPress dosyalarında sık görülür ve okumayı durdurur. */
    public function readable(string $name): string
    {
        $copy = $this->directory.'/okunan/'.sha1($name).'.xml';

        if (! is_file($copy)) {
            File::ensureDirectoryExists(dirname($copy), 0700);
            $from = fopen($this->path($name), 'r');
            $to = fopen($copy.'.yarim', 'w') ?: throw self::unwritable();

            while (! feof($from)) {
                $chunk = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) fread($from, 1 << 20));
                fwrite($to, $chunk) === strlen($chunk) || throw self::unwritable();
            }

            array_map(fclose(...), [$from, $to]);
            File::move($copy.'.yarim', $copy);
        }

        return $copy;
    }

    /** "uploads" dizininin ZIP'inde bu adresin dosyası varsa geçici kopyası. */
    public function upload(string $url, string $target): bool
    {
        if (! preg_match('#/uploads/([^?\#]+)#i', $url, $match) || str_contains($match[1], '..')) {
            return false;
        }

        if ($this->opened !== $archives = $this->archives()) {
            $this->zips = array_map(fn (string $name) => $this->open($this->path($name)), array_keys($archives));
            $this->opened = $archives;
        }

        $relative = rawurldecode($match[1]);

        foreach ($this->zips as $zip) {
            foreach (['uploads/', '', 'wp-content/uploads/', 'public_html/wp-content/uploads/'] as $root) {
                $entry = $zip->statName($root.$relative);

                if ($entry !== false && $entry['size'] <= Fetcher::LIMIT && $stream = $zip->getStream($entry['name'])) {
                    $this->write($stream, $target);

                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<string> */
    private function inside(string $file): array
    {
        $zip = $this->open($file);
        $found = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);

            if (preg_match('/(^|\/)[^.\/][^\/]*\.xml$/i', $entry['name']) && ! preg_match('#(^|/)(__MACOSX|uploads)/#', $entry['name'])) {
                $entry['size'] <= 1024 ** 3 || throw new ImportFailed(__('ZIP içindeki dosya çok büyük. XML dosyasını dosya yöneticisiyle yükleyin.'));
                $found[] = $entry['name'];
            }
        }

        $zip->close();

        return array_slice($found, 0, 100);
    }

    private function open(string $file): ZipArchive
    {
        $zip = new ZipArchive;

        return $zip->open($file, ZipArchive::RDONLY) === true ? $zip : throw new ImportFailed(__('ZIP dosyası açılamadı; eksik yüklenmiş olabilir.'));
    }

    /** @param resource|false $stream */
    private function write($stream, string $target): void
    {
        $file = $stream ? @fopen($target, 'w') : false;
        $file && stream_copy_to_stream($stream, $file) !== false || throw self::unwritable();
        fclose($stream);
        fclose($file);
        @chmod($target, 0600);
    }

    private function free(string $base, string $extension): string
    {
        for ($name = $base, $number = 2; is_file("$this->directory/$name.$extension"); $number++) {
            $name = "$base-$number";
        }

        return "$this->directory/$name.$extension";
    }

    private function prepare(): void
    {
        is_dir($this->directory) || @mkdir($this->directory, 0700, true) || throw self::unwritable();
    }

    /** @return array<string, int> */
    private function sizes(string $extension): array
    {
        $files = array_filter(File::glob($this->directory.'/*'), fn (string $path) => is_file($path) && Str::lower(pathinfo($path, PATHINFO_EXTENSION)) === $extension);

        return array_combine(array_map(basename(...), $files), array_map(filesize(...), $files));
    }

    private static function unwritable(): ImportFailed
    {
        return new ImportFailed(__('Dosya yazılamadı. Disk alanını ve storage/app izinlerini denetleyin.'));
    }
}
