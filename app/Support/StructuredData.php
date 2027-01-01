<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Settings\Sections\General;
use App\Settings\Settings;

/** Arama motorlarının okuduğu schema.org verisi. Bütün değerler panelden ve içerikten gelir. */
class StructuredData
{
    public function __construct(private readonly Settings $settings, private readonly SiteUrls $urls) {}

    /** Blade "@context" sözcüğünü kendi yönergesi sanıp bozduğu için belge görünümde değil burada yazılır. */
    public function json(Page|Article|Entry|Type $item, Seo $seo): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => $this->for($item, $seo)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return list<array<string, mixed>> */
    private function for(Page|Article|Entry|Type $item, Seo $seo): array
    {

        $home = $item instanceof Page && $item->isHome();

        return array_values(array_filter([
            $home || $item instanceof Article ? $this->organization() : null,
            $home ? $this->website() : $this->breadcrumb($item, $seo),
            $item instanceof Article ? $this->article($item, $seo) : null,
        ]));
    }

    private function organization(): array
    {
        $general = $this->settings->section('genel');

        return array_filter([
            '@type' => $this->settings->get('seo.organization_type'),
            '@id' => $this->id('kurum'),
            'name' => $general['name'],
            'url' => $this->urls->absolute('/'),
            'logo' => $this->settings->medias('genel')->image('logo', 'default', ['w' => 512, 'fm' => 'png', 'fit' => 'max'], true),
            'email' => $general['email'],
            'telephone' => $general['phone'],
            'address' => $general['address'],
            'sameAs' => array_values(General::socialLinks($general)),
        ]);
    }

    private function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => $this->id('site'),
            'name' => $this->settings->get('genel.name'),
            'url' => $this->urls->absolute($this->urls->home(app()->getLocale())),
            'inLanguage' => app()->getLocale(),
            'publisher' => ['@id' => $this->id('kurum')],
        ];
    }

    private function breadcrumb(Page|Article|Entry|Type $item, Seo $seo): array
    {
        $locale = app()->getLocale();
        $steps = [[__('site.breadcrumb_home'), $this->urls->absolute($this->urls->home($locale))]];

        if ($item instanceof Article) {
            $steps[] = [__('site.breadcrumb_news'), $this->urls->absolute($this->urls->newsIndex($locale))];
        }

        if ($item instanceof Page) {
            foreach ($item->openAncestors($locale) as $parent) {
                $steps[] = [(string) $parent->title, $this->urls->absolute($this->urls->page($parent, $locale))];
            }
        }

        if ($item instanceof Entry && $list = $this->urls->type($item->type, $locale)) {
            $steps[] = [$item->type->listTitle(), $this->urls->absolute($list)];
        }

        $steps[] = [$item instanceof Type ? $item->listTitle() : (string) $item->title, $seo->canonical];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $step, int $index) => [
                '@type' => 'ListItem', 'position' => $index + 1, 'name' => $step[0], 'item' => $step[1],
            ], $steps, array_keys($steps)),
        ];
    }

    private function article(Article $item, Seo $seo): array
    {
        return array_filter([
            '@type' => 'NewsArticle',
            'headline' => (string) $item->title,
            'description' => $seo->description,
            'image' => $seo->image,
            'datePublished' => $seo->publishedAt,
            'dateModified' => $seo->modifiedAt,
            'inLanguage' => app()->getLocale(),
            'mainEntityOfPage' => $seo->canonical,
            'author' => filled($item->author_name) ? ['@type' => 'Person', 'name' => $item->author_name] : ['@id' => $this->id('kurum')],
            'publisher' => ['@id' => $this->id('kurum')],
        ]);
    }

    private function id(string $name): string
    {
        return $this->urls->absolute('/').'#'.$name;
    }
}
