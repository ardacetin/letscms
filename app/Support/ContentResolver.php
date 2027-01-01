<?php

namespace App\Support;

use A17\Twill\Models\Contracts\TwillModelContract;
use App\Entries\Types;
use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Slugs\PageSlug;
use App\Models\Type;
use App\Repositories\ArticleRepository;
use App\Repositories\EntryRepository;
use App\Repositories\PageRepository;
use App\Site\Site;

/**
 * Yolu yayındaki kayda çevirir. Taslak, ileri tarihli veya o dilde kapalı
 * kayıtlar bulunmaz. Eski (pasif) adresler kaydı bulur; güncel adres
 * Resolution::$path içindedir, denetleyici tek 301 üretir.
 */
class ContentResolver
{
    public function __construct(
        private readonly Site $site,
        private readonly SiteUrls $urls,
        private readonly PageRepository $pages,
        private readonly ArticleRepository $articles,
        private readonly EntryRepository $entries,
        private readonly Types $types,
    ) {}

    /** @return array{0: string, 1: list<string>} */
    public function splitLocale(string $path): array
    {
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        $locale = $this->site->defaultLocale();

        // Varsayılan dilin ön ekli adresi de tanınır; denetleyici ön eksiz adrese yönlendirir.
        if (in_array($segments[0] ?? null, $this->site->locales(), true)) {
            $locale = array_shift($segments);
        }

        return [$locale, $segments];
    }

    public function resolve(string $path): ?Resolution
    {
        return $this->find(...$this->splitLocale($path));
    }

    /** Varsayılan dil panelden değiştirilmeden önce ön eksiz olan adresin yeni karşılığı. */
    public function resolveMoved(string $path): ?Resolution
    {
        [$locale, $segments] = $this->splitLocale($path);

        if ($segments === [] || $locale !== $this->site->defaultLocale()) {
            return null;
        }

        foreach ($this->site->secondaryLocales() as $other) {
            if ($resolution = $this->find($other, $segments)) {
                return $resolution;
            }
        }

        return null;
    }

    /** @param list<string> $segments */
    private function find(string $locale, array $segments): ?Resolution
    {
        // Twill'in adres sorguları uygulama diline göre çalışır.
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $item = match (count($segments)) {
                0 => $this->homePage(),
                1 => $this->types->at($segments[0], $locale, archive: true) ?? $this->page($segments) ?? $this->types->formerlyAt($segments[0], $locale),
                2 => $this->entry($this->types->at($segments[0], $locale), $segments[1])
                    ?? ($this->isNewsBase($segments[0], $locale) ? $this->articles->forSlug($segments[1], ['medias', 'blocks.files']) : null)
                    ?? $this->page($segments)
                    ?? $this->entry($this->types->formerlyAt($segments[0], $locale), $segments[1]),
                default => $this->page($segments),
            };

            $current = $item ? $this->urls->for($item, $locale) : null;

            return $current === null ? null : new Resolution($item, $locale, $current);
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * Adresin son bölümü sayfayı tek başına belirler. Önceki bölümler şimdiki veya eski
     * sayfa adresleriyse sayfa bulunur; taşınmış sayfayı denetleyici güncel adrese yönlendirir.
     *
     * @param  list<string>  $segments
     */
    private function page(array $segments): Page|TwillModelContract|null
    {
        $slug = array_pop($segments);

        if (count($segments) >= PageTree::LEVELS
            || array_any($segments, fn (string $parent) => ! PageSlug::query()->where(['locale' => app()->getLocale(), 'slug' => $parent])->exists())) {
            return null;
        }

        return $this->pages->forSlug($slug, ['medias', 'blocks.files']);
    }

    private function entry(?Type $type, string $slug): Entry|TwillModelContract|null
    {
        return $type === null ? null : $this->entries->forSlug($slug, ['medias', 'files', 'blocks.files'], [], ['type_id' => $type->id]);
    }

    private function homePage(): Page|TwillModelContract|null
    {
        return Page::query()
            ->published()
            ->where('template', PageTemplate::Home->value)
            ->withActiveTranslations()
            ->with(['slugs', 'medias', 'blocks.files'])
            ->first();
    }

    /** Güncel haber tabanını ve haber sayfasının önceki adreslerini kabul eder. */
    private function isNewsBase(string $segment, string $locale): bool
    {
        if ($segment === $this->urls->newsBase($locale) || $segment === trans('site.news_base', [], $locale)) {
            return true;
        }

        return Page::query()
            ->where('template', PageTemplate::News->value)
            ->forInactiveSlug($segment)
            ->exists();
    }

    /** @return array<string, string> dil => arama sonuçları; ana sayfası yayında olan diller */
    public function searchAlternates(string $query): array
    {
        $home = Page::query()->published()->where('template', PageTemplate::Home->value)->with(['translations', 'slugs'])->first();
        $suffix = $query === '' ? '' : '?'.http_build_query(['q' => $query]);

        return $home === null ? [] : collect($this->alternates($home))
            ->map(fn (string $path, string $locale) => $this->urls->search($locale).$suffix)->all();
    }

    /** @return array<string, string> dil => yol; yalnızca yayında olan çeviriler */
    public function alternates(Page|Article|Entry|Type $item): array
    {
        $alternates = [];

        foreach ($this->site->locales() as $locale) {
            if (($item instanceof Type || $item->hasActiveTranslation($locale)) && $path = $this->urls->for($item, $locale)) {
                $alternates[$locale] = $path;
            }
        }

        return $alternates;
    }
}
