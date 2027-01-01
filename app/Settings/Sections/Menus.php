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

    public function menuArea(): PanelArea
    {
        return PanelArea::Content;
    }

    public function description(): string
    {
        return __('Sıra, sürükleyerek değiştirilir. Seçilen sayfanın adresi değişse de bağlantı çalışır; o dilde yayında olmayan sayfa menüde görünmez.');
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

        return $row + ['summary' => (($row['child'] ?? false) ? '– ' : '').$label];
    }

    /** @return list<Field> */
    private function linkFields(bool $withChildren): array
    {
        return [
            Field::select('page', 'İç sayfa', fn () => ['' => 'Seçilmedi'] + $this->pages())->note('İçerik türlerinin liste sayfaları da burada seçilir.'),
            Field::select('file', 'Belge', fn () => ['' => 'Seçilmedi'] + $this->files())->note('Yalnızca iç sayfa seçilmediğinde kullanılır. Belgeler medya kütüphanesinin "Dosyalar" sekmesine yüklenir.'),
            Field::text('label', 'Menü metni', 60)->translatable()->note('İç sayfada boş bırakılırsa sayfa başlığı kullanılır. Belgede ve dış adreste zorunludur.'),
            Field::text('url', 'Dış adres', 500)->placeholder('https://')->note('Yalnızca iç sayfa ve belge seçilmediğinde kullanılır.')
                ->rules(function (string $attribute, mixed $value, Closure $fail) {
                    if (ExternalUrl::clean($value) === null) {
                        $fail('Dış adres https:// ile başlamalı.');
                    }
                }),
            ...($withChildren ? [
                Field::toggle('child', 'Üstündeki başlığın alt bağlantısı')->note('Bağlantı, listede kendisinden önce gelen ilk başlığın altında açılır.'),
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
                if (blank($link['page'] ?? null)) {
                    if (blank($link['file'] ?? null)) {
                        $rules["repeaters.$place.$index.url"] = ['required'];
                    }

                    if (collect($link['label'] ?? [])->filter()->isEmpty()) {
                        $rules["repeaters.$place.$index.label.".config('site.default_locale')] = ['required'];
                    }
                }
            }
        }

        return $rules;
    }
}
