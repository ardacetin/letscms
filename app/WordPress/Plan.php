<?php

namespace App\WordPress;

use App\Entries\Types;
use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Settings\Sections\Menus;
use App\Settings\Settings;
use App\Site\Languages;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Okunan dosyanın özeti ve yöneticinin aktarımdan önce yapacağı seçimler. */
class Plan
{
    public const TARGETS = ['page' => 'Sayfa', 'news' => 'Haber', 'announcement' => 'Duyuru', '' => 'Aktarma'];

    /** Kendi yolu olan kayıt türleri; içerik türü listesinde sorulmaz. */
    public const HANDLED = ['attachment', 'nav_menu_item', 'wp_navigation', 'wp_block', ...FormConverter::TYPES];

    /** Tema ve eklentilerin kendi kayıtları; ziyaretçinin gördüğü içerik değildir. */
    private const TECHNICAL = '/^(salient_|nectar_|elementor_|e-|et_|fusion_|avada_|astra-|wpmtk_|wpcode|ct_|ppress|rank_math|aioseo|acf-|wp_|oembed_|custom_css|customize_)|(snippet|shortcoder|popup|template|template_part|global_styles|font_face|font_family)s?$/';

    public function __construct(private readonly Settings $settings) {}

    /** @return array<string, string> eski türün gidebileceği yerler */
    public function targets(string $type): array
    {
        $own = app(Types::class)->all()->mapWithKeys(fn (Type $own) => ["tur-$own->id" => __('":type" içerik türü', ['type' => $own->title])])->all();

        // Ana sayfa, haber listesi ve alt sayfalar yalnızca sayfa olabilir.
        return array_map(fn (string $label) => __($label), $type === 'page' ? self::TARGETS : array_slice(self::TARGETS, 0, 3, true) + [TypeImporter::NEW => 'Yeni içerik türü'] + $own + self::TARGETS);
    }

    /** Sayfa olarak aktarılmış, içerik türüne taşınabilecek kayıtlar. @return array<string, int> */
    public function asPages(WordPressImport $import): array
    {
        return $import->records()->whereNotIn('type', ['page', 'post', ...self::HANDLED])->where('status', WordPressRecord::DONE)->where('target_type', 'pages')
            ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all();
    }

    private function guess(WordPressImport $import, string $type): string
    {
        $known = $import->records()->where('type', $type)->where('status', WordPressRecord::DONE)->whereNotNull('target_id')->first()?->target();

        return match (true) {
            $type === 'page', $known instanceof Page => 'page',
            $type === 'post' => 'news',
            preg_match(self::TECHNICAL, $type) === 1 => '',
            $known instanceof Article => $known->type,
            $known instanceof Entry && app(Types::class)->find((int) $known->type_id) !== null => "tur-$known->type_id",
            default => TypeImporter::NEW,
        };
    }

    /** @return array<string, int> */
    public function types(WordPressImport $import): array
    {
        return $import->records()->whereNotIn('type', self::HANDLED)->selectRaw('type, count(*) as total')->groupBy('type')
            ->orderByRaw("type = 'page' desc, type = 'post' desc, type")->pluck('total', 'type')->all();
    }

    /** @return array<string, int> */
    public function others(WordPressImport $import): array
    {
        return $import->records()->whereIn('type', self::HANDLED)->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all();
    }

    /** @return list<string> eski sitede içeriği olan diller; belirsizler varsayılan dildedir */
    public function languages(WordPressImport $import): array
    {
        $found = $import->records()->whereNotIn('type', self::HANDLED)->distinct()->pluck('locale');

        return $found->map(fn (?string $locale) => $locale ?? self::defaultLanguage($import))->unique()->sort()->values()->all();
    }

    public static function defaultLanguage(WordPressImport $import): string
    {
        return strtolower(substr($import->info['language'] ?: config('site.default_locale'), 0, 2));
    }

    /** @return array<string, array{name: string, count: int}> menünün eski sitedeki adı */
    public function menus(WordPressImport $import): array
    {
        $menus = [];

        foreach ($import->records()->whereIn('type', ['nav_menu_item', 'wp_navigation'])->lazyById(200) as $record) {
            [$key, $name] = self::menuOf($record);
            $menus[$key] ??= ['name' => $name, 'count' => 0];
            $menus[$key]['count']++;
        }

        return $menus;
    }

    /**
     * Eski temadan kalan menüler dışa aktarma dosyasında durur. Aynı dilde birden çok üst menü adayı varsa
     * adı ana menü olan, yoksa en son düzenlenen önerilir; ötekilerin yeri boş kalır.
     *
     * @param  array<string, string>  $guess
     * @return array<string, string>
     */
    private function onlyCurrent(WordPressImport $import, array $guess): array
    {
        $locales = $import->records()->whereNotNull('locale')->pluck('locale', 'source');
        $facts = [];

        foreach ($import->records()->whereIn('type', ['nav_menu_item', 'wp_navigation'])->lazyById(200) as $record) {
            [$key, $name] = self::menuOf($record);
            $fact = $facts[$key] ?? ['main' => preg_match('/ana|main|primary|header|üst/iu', $key.$name), 'last' => 0, 'locales' => []];
            $fact['last'] = max($fact['last'], (int) $record->data['id']);
            $fact['locales'][] = $locales['wp:'.($record->data['meta']['_menu_item_object_id'] ?? '')] ?? null;
            $facts[$key] = $fact;
        }

        return collect($guess)->filter(fn (string $place) => $place === 'header')->keys()
            ->groupBy(fn (int|string $key) => collect($facts[$key]['locales'])->filter()->countBy()->sortDesc()->keys()->first() ?? self::defaultLanguage($import))
            ->flatMap(fn (Collection $keys) => $keys->sortByDesc(fn (int|string $key) => [$facts[$key]['main'], $facts[$key]['last']])->slice(1))
            ->reduce(fn (array $kept, int|string $key) => [$key => ''] + $kept, $guess);
    }

    /** @return array{string, string} */
    public static function menuOf(WordPressRecord $record): array
    {
        if ($record->type === 'wp_navigation') {
            return ['blok-'.$record->data['id'], $record->title ?: __('Gezinme')];
        }

        $term = collect($record->data['terms'])->firstWhere(0, 'nav_menu');

        return [$term[1] ?? '-', $term[2] ?? __('Adsız menü')];
    }

    /** @return Collection<int, WordPressRecord> */
    public function pages(WordPressImport $import): Collection
    {
        return $import->records()->where('type', 'page')->orderBy('title')->select(['id', 'title', 'link', 'locale'])->selectRaw("json_unquote(json_extract(data, '$.status')) as durum")->get();
    }

    public function existing(PageTemplate $template): ?Page
    {
        return Page::query()->where('template', $template->value)->first();
    }

    /** @return array<string, mixed> */
    public function defaults(WordPressImport $import): array
    {
        $languages = $this->languages($import);
        $menus = $this->menus($import);
        // Menüsü bir kez aktarılan sitede yönetici onu düzenlemiş olabilir; yeniden aktarım bunu kendiliğinden önermez.
        $hasMenus = WordPressImport::query()->whereKeyNot($import->id)->where('site', $import->site)->where(fn ($query) => $query->where('info->menu_yayinda', true)->orWhere('info->menu_taslakta', true))->exists();
        $pages = $this->pages($import);
        $default = self::defaultLanguage($import);
        $main = $pages->filter(fn (WordPressRecord $page) => ($page->locale ?? $default) === $default);
        $open = $main->where('durum', 'publish');
        $home = $open->first(fn (WordPressRecord $page) => rtrim((string) $page->link, '/') === $import->site)
            ?? $open->first(fn (WordPressRecord $page) => preg_match('#/(anasayfa|ana-sayfa|home|homepage|home-page)/?$#', (string) $page->link) === 1);
        $news = $open->first(fn (WordPressRecord $page) => preg_match('#/(haberler|haber|blog|news|duyurular|yazilar|guncel)/?$#', (string) $page->link) === 1);
        $guess = [];

        foreach ($menus as $key => $menu) {
            $guess[$key] = match (true) {
                preg_match('/foot|alt|dip/iu', $key.$menu['name']) === 1 => 'footer',
                preg_match('/top|üst bar|ust-bar|utility|yardımcı|secondary/iu', $key.$menu['name']) === 1 => 'utility',
                preg_match('/sosyal|social/iu', $key.$menu['name']) === 1 => '',
                default => 'header',
            };
        }

        $guess = $this->onlyCurrent($import, $guess);

        return [
            'turler' => array_map(fn (string $type) => $this->guess($import, $type), array_combine($types = array_keys($this->types($import)), $types)),
            'diller' => array_combine($languages, array_map(fn (string $code) => in_array($code, getLocales(), true) ? $code : (count($languages) === 1 ? config('site.default_locale') : ''), $languages)),
            'anasayfa' => $this->existing(PageTemplate::Home) ? null : $home?->id,
            'haberler' => $this->existing(PageTemplate::News) ? null : $news?->id,
            'menuler' => array_map(fn (string $place) => $hasMenus ? '' : $place, $guess),
            'yayin' => 'koru',
            'kimlik' => $this->settings->version('genel') <= 1,
            'alanlar' => false,
        ];
    }

    /** @return array<string, mixed> doğrulama kuralları */
    public function rules(WordPressImport $import): array
    {
        $page = ['nullable', Rule::exists('wordpress_records', 'id')->where('import_id', $import->id)->where('type', 'page')];

        return [
            'turler' => ['array'], 'turler.*' => ['nullable', Rule::in(array_keys($this->targets('')))],
            'diller' => ['array'], 'diller.*' => ['nullable', Rule::in(getLocales())],
            'menuler' => ['array'], 'menuler.*' => ['nullable', Rule::in(array_keys(Menus::PLACES))],
            'anasayfa' => $page, 'haberler' => [...$page, 'different:anasayfa'],
            'yayin' => ['required', Rule::in(['koru', 'taslak'])],
        ];
    }

    /** Yalnızca dosyada bulunan türler, diller ve menüler. */
    public function options(WordPressImport $import, array $input): array
    {
        $only = fn (string $name, array $keys) => collect($keys)->mapWithKeys(fn (string $key) => [$key => (string) ($input[$name][$key] ?? '')])->all();

        $types = $only('turler', array_map(strval(...), array_keys($this->types($import))));

        return [
            'turler' => array_merge($types, isset($types['page']) && ! isset(self::TARGETS[$types['page']]) ? ['page' => 'page'] : []), 'diller' => $only('diller', $this->languages($import)),
            'menuler' => $only('menuler', array_map(strval(...), array_keys($this->menus($import)))),
            'anasayfa' => ($input['anasayfa'] ?? null) ? (int) $input['anasayfa'] : null, 'haberler' => ($input['haberler'] ?? null) ? (int) $input['haberler'] : null,
            'yayin' => $input['yayin'], 'kimlik' => (bool) ($input['kimlik'] ?? false), 'alanlar' => (bool) ($input['alanlar'] ?? false),
        ];
    }

    public static function languageName(string $code): string
    {
        return Languages::available()[$code] ?? Str::upper($code);
    }
}
