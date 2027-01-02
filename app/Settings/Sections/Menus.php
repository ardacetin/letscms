<?php

namespace App\Settings\Sections;

use A17\Twill\Models\File;
use App\Entries\Types;
use App\Enums\PanelArea;
use App\Models\Page;
use App\Models\Type;
use App\Settings\Field;
use App\Settings\Section;
use App\Support\ExternalUrl;
use Closure;

class Menus extends Section
{
    public const PLACES = ['header' => 'Üst menü', 'utility' => 'Yardımcı menü', 'footer' => 'Alt menü'];

    /** Sayfa numaralarından ayırmak için içerik türünün önüne gelir: "t5". */
    public const TYPE = 't';

    /** Ana başlığın altında açılabilen kademe sayısı. */
    public const DEPTH = 3;

    public const LABEL = 150;

    /** Bağlantının türü => adresini veren alan */
    private const KINDS = ['sayfa' => 'page', 'belge' => 'file', 'adres' => 'url', 'baslik' => null];

    /** @var array<string, string>|null */
    private ?array $titles = null;

    public function key(): string
    {
        return 'menuler';
    }

    public function title(): string
    {
        return __('Menüler');
    }

    public function area(): PanelArea
    {
        return PanelArea::Menus;
    }

    public function description(): string
    {
        return __('Sıra, sürükleyerek değiştirilir. Seçilen sayfanın adresi değişse de bağlantı çalışır; o dilde yayında olmayan sayfa menüde görünmez.');
    }

    protected function places(): array
    {
        return [
            'Üst menü' => ['ust', 'Sayfanın üstündeki ana menü; dar ekranda menü düğmesinin içindedir.'],
            'Yardımcı menü' => ['bant', 'Bazı üst menü görünümlerinde ana menünün üstündeki küçük satır. Diğer görünümlerde kullanılmaz.'],
            'Alt menü' => ['alt', 'Her sayfanın altındaki bağlantı listesi.'],
        ];
    }

    protected function groups(): array
    {
        return collect(self::PLACES)->mapWithKeys(fn (string $label, string $place) => [
            $label => [Field::repeater($place, 'Bağlantı', $this->linkFields($place === 'header'), 'summary')->trigger('Bağlantı ekle')->siteOnly()],
        ])->all();
    }

    /** Metni boş bırakılan bağlantı da listede sayfa başlığıyla tanınır. */
    public function describeRow(string $repeater, array $row): array
    {
        $label = ($row['label'][config('site.default_locale')] ?? '') ?: ($this->titles ??= $this->pages())[$row['page'] ?? ''] ?? $row['url'] ?? '';

        return $row + ['summary' => str_repeat("\u{2003}\u{2003}", self::level($row)).$label];
    }

    /** v1.0.14 ve öncesinde satırda yalnızca "alt bağlantı" işareti vardı. */
    public static function level(array $row): int
    {
        return min(self::DEPTH, max(0, (int) ($row['level'] ?? ($row['child'] ?? false))));
    }

    public function complete(?array $content): array
    {
        return self::withLevels(parent::complete($content));
    }

    public function normalized(array $content): array
    {
        return self::withLevels(parent::normalized($content));
    }

    public function validated(array $payload, array $current = []): array
    {
        $payload['repeaters'] = self::withLevels(array_map(self::onlyChosen(...), $payload['repeaters'] ?? []));

        return self::withLevels(parent::validated($payload, $current));
    }

    /** Türü değiştirilen satırda ekrandan kalkan eski seçim sitede kalmaz. */
    private static function onlyChosen(mixed $rows): mixed
    {
        return ! is_array($rows) ? $rows : array_map(fn (mixed $row) => is_array($row) && self::named($row)
            ? array_replace($row, array_fill_keys(array_diff(['page', 'file', 'url'], [self::KINDS[$row['kind']]]), null)) : $row, $rows);
    }

    /** Dördüncü türün alanı yoktur; isset() onu tanımsız sayar. */
    private static function named(array $row): bool
    {
        return is_string($row['kind'] ?? null) && array_key_exists($row['kind'], self::KINDS);
    }

    private static function kind(array $row, string $place): string
    {
        return match (true) {
            filled($row['page'] ?? null) => 'sayfa',
            filled($row['file'] ?? null) => 'belge',
            filled($row['url'] ?? null) => 'adres',
            default => self::named($row) ? $row['kind'] : ($place === 'header' ? 'baslik' : 'adres'),
        };
    }

    /** "child", sürüm geri alınırsa eski kodun menüyü iki kademeli göstermesi için saklanır. */
    private static function withLevels(array $content): array
    {
        if (is_array($content['header'] ?? null)) {
            $content['header'] = array_map(fn (mixed $row) => is_array($row)
                ? ['level' => (string) self::level($row), 'child' => self::level($row) > 0] + $row : $row, $content['header']);
        }

        foreach (array_keys(self::PLACES) as $place) {
            if (is_array($content[$place] ?? null)) {
                $content[$place] = array_map(fn (mixed $row) => is_array($row) ? ['kind' => self::kind($row, $place)] + $row : $row, $content[$place]);
            }
        }

        return $content;
    }

    /** @return list<Field> */
    private function linkFields(bool $withChildren): array
    {
        return [
            Field::select('kind', 'Bağlantı neye gitsin?', ['sayfa' => 'Sitedeki bir sayfaya', 'belge' => 'Bir belgeye (PDF gibi)', 'adres' => 'Başka bir siteye', ...($withChildren ? ['baslik' => 'Hiçbir yere, yalnızca altını açan başlık'] : [])])->default('sayfa'),
            ...($withChildren ? [
                Field::select('level', 'Menüdeki yeri', ['0' => 'Ana başlık', '1' => '1. alt kademe', '2' => '2. alt kademe', '3' => '3. alt kademe'])->default('0')
                    ->note('Alt kademe, listede üstünde duran satırın altında açılır.'),
            ] : []),
            Field::select('page', 'Sayfa', fn () => ['' => 'Seçilmedi'] + $this->pages())->showWhen('kind', 'sayfa'),
            Field::select('file', 'Belge', fn () => ['' => 'Seçilmedi'] + $this->files())->note('Belgeler medya kütüphanesinin "Dosyalar" sekmesine yüklenir.')->showWhen('kind', 'belge'),
            Field::text('url', 'Dış adres', 500)->placeholder('https://')->showWhen('kind', 'adres')
                ->rules(function (string $attribute, mixed $value, Closure $fail) {
                    if (ExternalUrl::clean($value) === null) {
                        $fail(__('Dış adres https:// ile başlamalı.'));
                    }
                }),
            Field::text('label', 'Menüde yazacak metin', self::LABEL)->translatable()->note('Sayfada boş bırakılırsa sayfanın başlığı yazılır.'),
            ...($withChildren ? [
                Field::text('description', 'Kısa açıklama', 90)->translatable()->note('Yalnızca geniş açılır menüde görünür.'),
            ] : []),
        ];
    }

    /** @return array<string, string> */
    private function pages(): array
    {
        return Page::query()->with('translations')->orderBy('id')->get()
            ->mapWithKeys(fn (Page $page) => [(string) $page->id => $page->title.($page->published ? '' : ' (taslak)')])->all()
            + app(Types::class)->all()->filter(fn (Type $type) => $type->option('archive'))->mapWithKeys(fn (Type $type) => [self::TYPE.$type->id => __(':type (liste sayfası)', ['type' => $type->title])])->all();
    }

    /** @return array<string, string> */
    private function files(): array
    {
        return File::query()->orderBy('filename')->orderBy('id')->pluck('filename', 'id')->mapWithKeys(fn (string $name, int $id) => [(string) $id => $name])->all();
    }

    protected function extraRules(array $payload): array
    {
        $rules = [];

        foreach (array_keys(self::PLACES) as $place) {
            foreach ($payload[$place] ?? [] as $index => $link) {
                $field = self::KINDS[$kind = self::kind($link, $place)];

                if ($field !== null && blank($link[$field] ?? null)) {
                    $rules["repeaters.$place.$index.$field"] = ['required'];
                }

                if ($kind === 'baslik' && self::level($payload[$place][$index + 1] ?? []) <= self::level($link)) {
                    $rules["repeaters.$place.$index.kind"] = [fn (string $attribute, mixed $value, Closure $fail) => $fail(__('":label" başlığının altında bağlantı yok. Altına bir alt kademe satırı ekleyin veya başlığa sayfa seçin.', ['label' => collect($link['label'] ?? [])->filter()->first()]))];
                }

                if ($kind !== 'sayfa') {
                    if (collect($link['label'] ?? [])->filter()->isEmpty()) {
                        $rules["repeaters.$place.$index.label.".config('site.default_locale')] = ['required'];
                    }
                }
            }
        }

        return $rules;
    }
}
