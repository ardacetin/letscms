<?php

namespace App\Support;

use App\Design\SiteDesign;
use App\Models\Article;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Support\Str;

/** Bir kaydın <head> bilgileri. */
class Seo
{
    /** @param array<string, string> $alternates dil => tam adres */
    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly ?string $canonical = null,
        public readonly ?string $image = null,
        public readonly array $alternates = [],
        public readonly string $type = 'website',
        public readonly ?string $publishedAt = null,
        public readonly bool $indexable = true,
    ) {}

    /** @param array<string, string> $alternates dil => yol */
    public static function forItem(Page|Article $item, ?string $path, array $alternates, int $pageNumber = 1, ?string $category = null): self
    {
        $settings = SiteSetting::current();
        $urls = app(SiteUrls::class);
        $title = $item->seo_title ?: self::defaultTitle($item, $settings);

        if ($category !== null) {
            $title = app(SiteDesign::class)->category($category, app()->getLocale())['label'].' | '.$title;
        }

        if ($pageNumber > 1) {
            $title .= ' ('.__('site.page_number', ['number' => $pageNumber]).')';
        }

        $query = http_build_query(array_filter(['kategori' => $category, 'page' => $pageNumber > 1 ? $pageNumber : null]));

        return new self(
            title: $title,
            description: Str::limit(trim((string) ($item->seo_description ?: $item->summary)), 300) ?: null,
            canonical: $path === null ? null : $urls->absolute($path).($query === '' ? '' : '?'.$query),
            image: $item->shareImageUrl() ?? $settings->socialImage('share', 'default', [], true),
            // Sayfa numaraları ve kategoriler diller arasında eşleşmez; yalnızca listenin kendisinde verilir.
            alternates: $query !== '' || count($alternates) < 2
                ? []
                : array_map($urls->absolute(...), $alternates),
            type: $item instanceof Article ? 'article' : 'website',
            publishedAt: $item instanceof Article ? $item->publish_start_date?->toIso8601String() : null,
            indexable: $path !== null,
        );
    }

    private static function defaultTitle(Page|Article $item, SiteSetting $settings): string
    {
        $name = (string) $settings->name;
        $title = (string) $item->title;

        return $title === '' || $title === $name ? $name : $title.' | '.$name;
    }
}
