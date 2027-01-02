<?php

namespace App\Forms;

use App\Enums\FormFieldType;
use App\Models\Form;
use App\Models\FormEntry;
use App\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Panelde saklanan form yanıtları. Yanıtlar ve yüklenen dosyalar şifreli durur, saklama süresi
 * (yönetici süresiz seçmediyse) dolunca silinir ve hiçbir koşulda günlüğe yazılmaz.
 */
class Entries
{
    private const NEXT = 'yanit-siradaki-silme';

    /** Saklanan dosyaların toplam sınırı; ziyaretçi sunucunun diskini dolduramaz. */
    private const SPACE = 1024 * 1024 * 1024;

    public function __construct(private readonly Settings $settings, private readonly string $directory) {}

    /**
     * @param  list<array{type: FormFieldType, label: string, value: string}>  $answers
     * @param  list<UploadedFile>  $files
     */
    public function store(Form $form, array $answers, array $files): ?FormEntry
    {
        $options = $this->settings->live('form-yanitlari');

        if (! $options['store'] || $form->option('no_store')) {
            return null;
        }

        $written = [];

        try {
            $size = array_sum(array_map(fn (UploadedFile $file) => (int) $file->getSize(), $files));
            $fits = $options['files'] && ($size === 0 || $size + (int) FormEntry::query()->sum('bytes') <= self::SPACE);

            foreach ($files as $file) {
                $written[] = ['name' => Upload::name($file), 'file' => $fits ? $this->write((string) $file->get()) : null];
            }

            $entry = FormEntry::query()->create([
                'form_id' => $form->id, 'form_title' => $form->title, 'locale' => app()->getLocale(), 'bytes' => $fits ? $size : 0,
                'payload' => ['answers' => array_map(fn (array $answer) => ['type' => $answer['type']->value] + $answer, $answers), 'files' => $written],
            ]);
        } catch (Throwable $exception) {
            // Yanıt yine de e-postayla gider. Hata metni yazılanları içerebilir; yalnızca türü kaydedilir.
            Log::error('Form yanıtı panele kaydedilemedi.', ['form' => $form->id, 'exception' => $exception::class]);
            $this->deleteFiles(array_column($written, 'file'));

            return null;
        }

        Cache::has(self::NEXT) || $this->schedule();

        return $entry;
    }

    /** Dosyanın çözülmüş içeriği. */
    public function read(FormEntry $entry, int $index): string
    {
        $name = $entry->files()[$index]['file'] ?? null;
        abort_if($name === null || ! is_file($this->path($name)), 404);

        return Crypt::decryptString((string) File::get($this->path($name)));
    }

    /** @param Builder<FormEntry> $entries */
    public function delete(Builder $entries): int
    {
        $count = 0;

        // Dosya önce silinir: yarıda kalan işlem kaydı listede bırakır, sahipsiz dosya bırakmaz.
        foreach ($entries->lazyById(200) as $entry) {
            $this->deleteFiles(array_column($entry->files(), 'file'));
            $entry->delete();
            $count++;
        }

        return $count;
    }

    /** Saklama süresi dolanlar. @return Builder<FormEntry> */
    public static function expired(int $days): Builder
    {
        return FormEntry::query()->where('created_at', '<', now()->subDays($days));
    }

    public function prune(): void
    {
        $options = $this->settings->live('form-yanitlari');

        if (! $options['forever']) {
            $this->delete(self::expired($options['days']));
            $this->deleteOldFiles($options['days']);
        }

        $this->schedule();
    }

    /** Cron olmadığı için silme zamanı gelince siteye gelen ilk istek başlatır. */
    public function pruneIfDue(): void
    {
        $next = Cache::get(self::NEXT);

        if ($next !== null && $next <= now()->getTimestamp()) {
            $this->prune();
        }
    }

    /** Sıradaki silmenin zamanı; her istekte tabloya bakılmasın diye önbellekte durur. */
    private function schedule(): void
    {
        $options = $this->settings->live('form-yanitlari');
        $oldest = $options['forever'] ? null : FormEntry::query()->oldest('created_at')->first(['created_at'])?->created_at;
        $oldest === null ? Cache::forget(self::NEXT)
            : Cache::forever(self::NEXT, $oldest->addDays($options['days'])->getTimestamp() + 1);
    }

    private function write(string $content): string
    {
        File::ensureDirectoryExists($this->directory, 0700);
        $name = Str::lower(Str::random(40));

        if (File::put($this->path($name), Crypt::encryptString($content), true) === false) {
            throw new \RuntimeException('Dosya yazılamadı.');
        }

        return $name;
    }

    /** APP_KEY değiştiyse kayıttaki dosya adları okunamaz; süresi dolan dosya yine de diskte kalmaz. */
    private function deleteOldFiles(int $days): void
    {
        foreach (is_dir($this->directory) ? File::files($this->directory) : [] as $file) {
            if ($file->getMTime() < now()->subDays($days)->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }
    }

    /** @param list<?string> $names */
    private function deleteFiles(array $names): void
    {
        foreach (array_filter($names) as $name) {
            File::delete($this->path($name));
        }
    }

    private function path(string $name): string
    {
        return $this->directory.'/'.basename($name);
    }
}
