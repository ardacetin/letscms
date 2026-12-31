<?php

namespace App\Http\Controllers\Front;

use App\Models\Article;
use App\Models\Page;
use App\Settings\Settings;
use App\Site\Site;
use App\Support\SiteUrls;
use Illuminate\Http\Response;

class SitemapController
{
    public function sitemap(Site $site, SiteUrls $urls, Settings $settings): Response
    {
        abort_unless($settings->get('seo.sitemap'), 404);
        $types = $settings->get('seo.sitemap_types');
        $entries = [];

        foreach ($site->locales() as $locale) {
            foreach ([Page::class, Article::class] as $model) {
                $model::query()
                    ->published()
                    ->visible()
                    ->withActiveTranslations($locale)
                    ->where('noindex', false)
                    ->when($model === Article::class, fn ($query) => $query->whereIn('type', $types), fn ($query) => $query->when(! in_array('pages', $types, true), fn ($none) => $none->whereRaw('1 = 0')))
                    ->with($model::ADDRESS)
                    ->orderBy('id')
                    ->lazyById()
                    ->each(function (Page|Article $item) use (&$entries, $urls, $locale) {
                        if ($path = $urls->for($item, $locale)) {
                            $entries[] = ['loc' => $urls->absolute($path), 'lastmod' => $item->updated_at?->toAtomString()];
                        }
                    });
            }
        }

        return response(view('site.sitemap', ['entries' => $entries]), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    public function robots(SiteUrls $urls, Settings $settings): Response
    {
        // Canlı olmayan ve panelden gizlenen kurulumlar arama motorlarına kapalıdır.
        $lines = app()->isProduction() && $settings->get('seo.indexable')
            ? ['User-agent: *', 'Disallow: /'.config('twill.admin_app_path'), ...($settings->get('seo.sitemap') ? ['', 'Sitemap: '.$urls->absolute('/sitemap.xml')] : [])]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
