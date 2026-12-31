<?php

namespace App\Settings;

use A17\Twill\Models\User;
use App\Enums\PanelAction;
use App\Install\Installation;
use App\Models\SettingSection;
use App\Repositories\SettingSectionRepository;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Sitenin geçerli ayarları. Her istekte veritabanından tek sorguyla okunur; bu
 * yüzden yayımlanan değişiklik hemen görünür ve temizlenecek ayrı bir önbellek yoktur.
 */
class Settings
{
    /** @var array<string, array{live: ?array, draft: ?array, version: int, meta: array}>|null */
    private ?array $records = null;

    /** @var array<string, array<string, mixed>> bölüm => hazır içerik */
    private array $resolved = [];

    /** @var list<string> önizlemede taslağı gösterilen bölümler */
    private array $previewing = [];

    private bool $preview = false;

    public function __construct(private readonly SectionRegistry $registry) {}

    /** @return array<string, mixed> */
    public function section(string $key): array
    {
        return $this->resolved[$key] ??= $this->registry->find($key)->complete(
            in_array($key, $this->previewing, true) ? $this->draft($key) ?? $this->record($key)['live'] : $this->record($key)['live'],
        );
    }

    /** "bölüm.alan" */
    public function get(string $path): mixed
    {
        [$section, $field] = explode('.', $path, 2);

        return $this->section($section)[$field] ?? null;
    }

    public function text(string $path, ?string $locale = null): string
    {
        return trim((string) ($this->get($path)[$locale ?? app()->getLocale()] ?? ''));
    }

    /** Geçerli dilde boşsa varsayılan dildeki metin. */
    public function textOrDefault(string $path): string
    {
        return $this->text($path) ?: $this->text($path, config('site.default_locale'));
    }

    /** Görselleri Twill yardımcılarıyla okunabilen model. */
    public function medias(string $section): SettingSection
    {
        return app(SettingSectionRepository::class)->withMedias($this->registry->find($section), $this->section($section));
    }

    /** @return array<string, mixed> taslaktan bağımsız yayındaki içerik */
    public function live(string $key): array
    {
        return $this->registry->find($key)->complete($this->record($key)['live']);
    }

    /** @return array<string, mixed>|null */
    public function draft(string $key): ?array
    {
        $draft = $this->record($key)['draft'];

        return $draft === null ? null : $this->registry->find($key)->complete($draft);
    }

    public function version(string $key): int
    {
        return $this->record($key)['version'];
    }

    public function meta(string $key): array
    {
        return $this->record($key)['meta'];
    }

    /** @return list<string> taslağı olan bölümler */
    public function drafts(): array
    {
        return array_keys(array_filter($this->records(), fn (array $record) => $record['draft'] !== null));
    }

    public function isPreview(): bool
    {
        return $this->preview;
    }

    /** Bu istekte, kullanıcının görebildiği bölümlerin taslaklarını kullanır. */
    public function previewFor(User $user): void
    {
        $this->preview = true;
        $this->previewing = array_values(array_filter(
            $this->drafts(),
            fn (string $key) => $user->can('panel', [$this->registry->find($key)->area(), PanelAction::View]),
        ));
        $this->resolved = [];
    }

    public function reload(): void
    {
        $this->records = null;
        $this->resolved = [];
        $this->previewing = [];
        $this->preview = false;
    }

    private function record(string $key): array
    {
        return $this->records()[$key] ?? ['live' => null, 'draft' => null, 'version' => 0, 'meta' => []];
    }

    private function records(): array
    {
        try {
            return $this->records ??= DB::table('setting_sections')->get()->mapWithKeys(fn (object $row) => [$row->key => [
                'live' => $row->live === null ? null : json_decode($row->live, true),
                'draft' => $row->draft === null ? null : json_decode($row->draft, true),
                'version' => (int) $row->version,
                'meta' => $row->meta === null ? [] : json_decode($row->meta, true),
            ]])->all();
        } catch (QueryException $exception) {
            // Migration çalışmadan önce (kurulum, composer komutları, veritabanı olmayan paketleme makinesi) site.json varsayılanları geçerlidir.
            if ((app()->runningInConsole() || app(Installation::class)->running) && in_array($exception->getCode(), ['42S02', 1044, 1045, 1049, 1698, 2002], false)) {
                return $this->records = [];
            }

            throw $exception;
        }
    }
}
