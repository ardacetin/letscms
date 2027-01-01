<?php

namespace App\Design\Data;

use App\Design\SiteDesign;
use App\Models\Article;
use App\Settings\Sections\General;
use App\Settings\Settings;
use App\Support\ExternalUrl;
use App\Support\MenuBuilder;
use App\Support\SiteUrls;
use App\Tools\Consent;
use Closure;

/** Üst menü ve alt bilgi görünümlerine giden veri ("$site"). */
final readonly class Chrome
{
    /**
     * @param  list<array{label: string, url: string, active: bool, description: string, children: list<array>}>  $menu
     * @param  list<array{label: string, url: string, active: bool}>  $utility
     * @param  list<array{label: string, url: string, active: bool, dialog?: string}>  $footerMenu
     * @param  list<array{code: string, label: string, url: string, current: bool}>  $languages
     * @param  array<string, string>  $social
     * @param  list<array{label: string, value: string}>  $hours
     * @param  list<array{label: string, value: string}>  $imprint
     * @param  list<array{key: string, label: string, tone: int, url: string, active: bool}>  $categories
     * @param  array<string, string>  $texts
     */
    public function __construct(
        public string $name,
        public string $homeUrl,
        public string $newsUrl,
        public ?array $logo = null,
        public array $menu = [],
        public array $utility = [],
        public array $footerMenu = [],
        public array $languages = [],
        public string $email = '',
        public string $phone = '',
        public string $address = '',
        public ?string $mapUrl = null,
        public array $social = [],
        public string $socialStyle = 'name',
        public bool $socialOriginal = false,
        public array $hours = [],
        public array $imprint = [],
        public array $categories = [],
        public array $texts = [],
        public ?array $search = null,
        public ?array $newsletter = null,
        public ?array $donation = null,
        private ?Closure $latest = null,
    ) {}

    /** @param array<string, string> $alternates dil => yol */
    public static function current(array $alternates = []): self
    {
        $locale = app()->getLocale();
        $settings = app(Settings::class);
        $general = $settings->section('genel');
        $urls = app(SiteUrls::class);
        $menus = app(MenuBuilder::class);
        $design = app(SiteDesign::class);
        $newsUrl = $urls->newsIndex($locale);

        return new self(
            name: (string) $general['name'],
            homeUrl: $urls->homeLink($locale),
            newsUrl: $newsUrl,
            logo: $settings->medias('genel')->imageAsArray('logo', 'default', ['h' => 96]) ?: null,
            menu: $menus->items('header'),
            utility: $design->chromeUses('utility') ? $menus->items('utility') : [],
            // Tercih bağlantısı her alt bilgide menüyle birlikte çıkar; panelden kaldırılamaz.
            footerMenu: [...$menus->items('footer'), ...app(Consent::class)->link()],
            languages: self::languages($alternates, $locale),
            email: (string) $general['email'],
            phone: (string) $general['phone'],
            address: (string) $general['address'],
            mapUrl: ExternalUrl::clean($general['map_url']),
            social: General::socialLinks($general),
            socialStyle: (string) $general['social_style'],
            socialOriginal: $general['social_color'] === 'original',
            hours: self::pairs($settings->text('genel.hours')),
            imprint: self::pairs($settings->text('genel.imprint')),
            categories: array_map(fn (string|int $key) => $design->category((string) $key, $locale) + [
                'url' => $newsUrl.'?kategori='.$key,
                'active' => request()->query('kategori') === (string) $key,
            ], array_keys($design->categories())),
            texts: collect(General::TEXTS)->mapWithKeys(fn (string $text) => [$text => $settings->text('genel.'.$text)])->all(),
            search: $design->service('search'),
            newsletter: $design->service('newsletter'),
            donation: $design->service('donation'),
            latest: fn (int $limit) => NewsItem::list(Article::query()->publicListing()->limit($limit)->get()),
        );
    }

    /** Üst menüdeki arama bağlantısı; yalnızca sitenin kendi araması açıkken ve panelden istenirse. */
    public function searchUrl(): ?string
    {
        return isset($this->search['link']) ? $this->search['action'] : null;
    }

    /** @return list<NewsItem> */
    public function latest(int $limit): array
    {
        return $this->latest === null ? [] : ($this->latest)($limit);
    }

    public function text(string $name): string
    {
        return $this->texts[$name] ?? '';
    }

    public function phoneHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone);
    }

    public function hasContact(): bool
    {
        return $this->email !== '' || $this->phone !== '' || $this->address !== '';
    }

    /** Yalnızca bu içeriğin yayında olan dilleri; tek dil varsa seçim gösterilmez. */
    private static function languages(array $alternates, string $locale): array
    {
        return count($alternates) < 2 ? [] : array_map(fn (string $code) => [
            'code' => $code,
            'label' => trans('site.language_name', [], $code),
            'url' => $alternates[$code],
            'current' => $code === $locale,
        ], array_keys($alternates));
    }

    /**
     * "Pazartesi: 09.00 - 18.00" biçimindeki satırları ayırır.
     *
     * @return list<array{label: string, value: string}>
     */
    public static function pairs(string $lines): array
    {
        return collect(preg_split('/\R/u', $lines))
            ->map(fn (string $line) => array_map('trim', explode(':', $line, 2)))
            ->filter(fn (array $parts) => $parts[0] !== '')
            ->map(fn (array $parts) => ['label' => $parts[0], 'value' => $parts[1] ?? ''])
            ->values()->all();
    }
}
