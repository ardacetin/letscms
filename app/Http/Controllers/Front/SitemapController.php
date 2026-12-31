<?php

namespace App\Http\Controllers\Front;

use App\Models\Article;
use App\Models\Page;
use App\Site\Site;
use App\Support\SiteUrls;
use Illuminate\Http\Response;

class SitemapController
{
    public function sitemap(Site $site, SiteUrls $urls): Response
    {
        $entries = [];

        foreach ($site->locales() as $locale) {
            foreach ([Page::class, Article::class] as $model) {
                $model::query()
                    ->published()
                    ->visible()
                    ->withActiveTranslations($locale)
                    ->with('slugs')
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

    public function robots(SiteUrls $urls): Response
    {
        // Canlı olmayan kurulumlar arama motorlarına kapalıdır.
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /'.config('twill.admin_app_path'), '', 'Sitemap: '.$urls->absolute('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
