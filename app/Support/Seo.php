<?php

namespace App\Support;

use App\Design\SiteDesign;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Settings\Settings;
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
        public readonly ?string $modifiedAt = null,
    ) {}

    /** @param array<string, string> $alternates dil => yol */
    public static function forItem(Page|Article|Entry|Type $item, ?string $path, array $alternates, int $pageNumber = 1, ?string $category = null, string $categoryName = ''): self
    {
        $settings = app(Settings::class);
        $urls = app(SiteUrls::class);
        $own = fn (string $field, string $listField) => $item instanceof Type ? $item->text($listField) : (string) $item->$field;
        $title = $own('seo_title', 'seo_title') ?: self::defaultTitle($item, $settings);
        // Türün ayarı bütün kayıtlarını da kapsar.
        $hidden = $item instanceof Type ? $item->option('noindex') : $item->noindex || ($item instanceof Entry && $item->type?->option('noindex'));

        if ($category !== null) {
            $title = ($categoryName ?: app(SiteDesign::class)->category($category, app()->getLocale())['label']).' | '.$title;
        }

        if ($pageNumber > 1) {
            $title .= ' ('.__('site.page_number', ['number' => $pageNumber]).')';
        }

        $query = http_build_query(array_filter(['kategori' => $category, 'page' => $pageNumber > 1 ? $pageNumber : null]));

        return new self(
            title: $title,
            description: Str::limit(trim((string) ($own('seo_description', 'seo_description') ?: $own('summary', 'intro') ?: $settings->text('seo.description'))), 300) ?: null,
            canonical: $path === null ? null : $urls->absolute($path).($query === '' ? '' : '?'.$query),
            image: ($item instanceof Type ? null : $item->shareImageUrl()) ?? Picture::forSharing($settings->medias('seo'), 'share'),
            // Sayfa numaraları ve kategoriler diller arasında eşleşmez; yalnızca listenin kendisinde verilir.
            alternates: $query !== '' || count($alternates) < 2
                ? []
                : array_map($urls->absolute(...), $alternates),
            type: $item instanceof Article ? 'article' : 'website',
            publishedAt: $item instanceof Article ? $item->publish_start_date?->toIso8601String() : null,
            indexable: $path !== null && ! $hidden && $settings->get('seo.indexable'),
            modifiedAt: $item instanceof Article ? max($item->updated_at, $item->publish_start_date)?->toIso8601String() : null,
        );
    }

    private static function defaultTitle(Page|Article|Entry|Type $item, Settings $settings): string
    {
        $name = (string) $settings->get('genel.name');
        $title = $item instanceof Type ? $item->listTitle() : (string) $item->title;

        return $title === '' || $title === $name
            ? $name
            : strtr($settings->textOrDefault('seo.title_pattern') ?: '{baslik} | {site}', ['{baslik}' => $title, '{site}' => $name]);
    }
}
