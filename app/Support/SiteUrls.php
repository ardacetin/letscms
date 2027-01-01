<?php

namespace App\Support;

use App\Entries\Types;
use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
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

    /** Panelden tanımlanan türün liste sayfası; o dilde açık değilse null. */
    public function type(Type $type, string $locale): ?string
    {
        return app(Types::class)->opens($type, $locale) ? $this->prefix($locale).'/'.$type->baseIn($locale) : null;
    }

    /** Kaydın kendi sayfası; türü yayında değilse veya kayıtların ayrı sayfası yoksa null. */
    public function entry(Entry $entry, string $locale): ?string
    {
        $type = $entry->type;
        $slug = $entry->getSlug($locale);

        return $slug === '' || ! $type?->published || ! $type->option('detail') || $type->baseIn($locale) === '' ? null : $this->prefix($locale).'/'.$type->baseIn($locale).'/'.$slug;
    }

    public function for(Page|Article|Entry|Type $item, string $locale): ?string
    {
        return match (true) {
            $item instanceof Page => $this->page($item, $locale),
            $item instanceof Article => $this->article($item, $locale),
            $item instanceof Entry => $this->entry($item, $locale),
            default => $this->type($item, $locale),
        };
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
