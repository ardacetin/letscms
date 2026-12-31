<?php

namespace App\Support;

use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Page;
use App\Site\Site;

/** İçerik kayıtlarının herkese açık adreslerini üretir. */
class SiteUrls
{
    /** @var array<string, string> */
    private array $newsBases = [];

    public function __construct(private readonly Site $site) {}

    public function home(string $locale): string
    {
        return $this->prefix($locale) ?: '/';
    }

    /** Logo bağlantısı: ana sayfanın o dilde yayında çevirisi yoksa varsayılan dile gider. */
    public function homeLink(string $locale): string
    {
        $default = $this->site->defaultLocale();

        return $locale === $default || Page::query()->published()
            ->where('template', PageTemplate::Home->value)
            ->withActiveTranslations($locale)
            ->exists() ? $this->home($locale) : $this->home($default);
    }

    public function page(Page $page, string $locale): ?string
    {
        if ($page->isHome()) {
            return $this->home($locale);
        }

        $slug = $page->getSlug($locale);

        if ($slug === '') {
            return null;
        }

        // Üst sayfa o dilde yazılmamışsa adreste atlanır; yayında olmaması adresi değiştirmez.
        $parents = array_filter(array_map(fn (Page $parent) => $parent->getSlug($locale), $page->ancestors()));

        return $this->prefix($locale).'/'.implode('/', [...$parents, $slug]);
    }

    public function article(Article $article, string $locale): ?string
    {
        $slug = $article->getSlug($locale);

        return $slug === '' ? null : $this->newsIndex($locale).'/'.$slug;
    }

    public function for(Page|Article $item, string $locale): ?string
    {
        return $item instanceof Page ? $this->page($item, $locale) : $this->article($item, $locale);
    }

    /**
     * Haber adreslerinin tabanı "Haber listesi" sayfasının adresini izler.
     * Sayfa o dilde yayında değilse yapılandırmadaki sabit değer kullanılır.
     */
    public function newsBase(string $locale): string
    {
        return $this->newsBases[$locale] ??= Page::query()
            ->published()
            ->where('template', PageTemplate::News->value)
            ->withActiveTranslations($locale)
            ->with('slugs')
            ->first()
            ?->getSlug($locale) ?: trans('site.news_base', [], $locale);
    }

    public function newsIndex(string $locale): string
    {
        return $this->prefix($locale).'/'.$this->newsBase($locale);
    }

    /** Site içi aramanın sonuç sayfası. */
    public function search(string $locale): string
    {
        return $this->prefix($locale).'/'.trans('site.search.base', [], $locale);
    }

    /** Arama motorları için tam adres; alan adı istekten değil APP_URL'den gelir. */
    public function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').($path === '/' ? '/' : $path);
    }

    private function prefix(string $locale): string
    {
        return $locale === $this->site->defaultLocale() ? '' : '/'.$locale;
    }
}
