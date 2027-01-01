<?php

namespace App\WordPress;

use App\Enums\PageTemplate;
use App\Models\Page;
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

    public function __construct(private readonly Settings $settings) {}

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
        return $import->records()->where('type', 'page')->orderBy('title')->get(['id', 'title', 'link', 'locale']);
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
        $home = $main->first(fn (WordPressRecord $page) => rtrim((string) $page->link, '/') === $import->site);
        $news = $main->first(fn (WordPressRecord $page) => preg_match('#/(haberler|haber|blog|news|duyurular|yazilar|guncel)/?$#', (string) $page->link) === 1);
        $guess = [];

        foreach ($menus as $key => $menu) {
            $guess[$key] = match (true) {
                preg_match('/foot|alt|dip/iu', $key.$menu['name']) === 1 => 'footer',
                preg_match('/top|üst bar|ust-bar|utility|yardımcı|secondary/iu', $key.$menu['name']) === 1 => 'utility',
                preg_match('/sosyal|social/iu', $key.$menu['name']) === 1 => '',
                default => 'header',
            };
        }

        return [
            'turler' => array_map(fn (string $type) => $type === 'post' ? 'news' : 'page', array_combine($types = array_keys($this->types($import)), $types)),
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
            'turler' => ['array'], 'turler.*' => ['nullable', Rule::in(array_keys(self::TARGETS))],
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

        return [
            'turler' => $only('turler', array_map(strval(...), array_keys($this->types($import)))), 'diller' => $only('diller', $this->languages($import)),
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
