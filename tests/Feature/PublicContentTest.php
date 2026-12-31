<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Page;
use App\Repositories\PageRepository;
use Illuminate\Http\Request;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class PublicContentTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private function bilingual(array $languages): Page
    {
        return $this->page('Hakkımızda', 'hakkimizda', [
            'title' => ['tr' => 'Hakkımızda', 'en' => 'About'],
            'slug' => ['tr' => 'hakkimizda', 'en' => 'about'],
        ], $languages);
    }

    public function test_turkish_and_english_addresses_point_to_each_other(): void
    {
        $this->bilingual(['tr', 'en']);

        $this->get('/hakkimizda')->assertOk()->assertSee('Hakkımızda')
            ->assertSee('<html lang="tr"', false)
            ->assertSee('hreflang="en" href="http://localhost/en/about"', false);
        $this->get('/en/about')->assertOk()->assertSee('About')
            ->assertSee('<html lang="en"', false)
            ->assertSee('hreflang="tr" href="http://localhost/hakkimizda"', false);

        // Varsayılan dil panelden değişince eski adresler yaşasın diye önek tek adımda düzeltilir.
        $this->get('/about')->assertStatus(301)->assertRedirect('/en/about');
        $this->get('/en/hakkimizda')->assertNotFound();
        $this->get('/sitemap.xml')->assertSee('http://localhost/en/about');
    }

    public function test_inactive_translation_is_hidden_and_not_replaced_by_turkish(): void
    {
        $this->bilingual(['tr']);

        $this->get('/en/about')->assertNotFound()->assertDontSee('Hakkımızda');
        $this->get('/hakkimizda')->assertOk()->assertDontSee('/en/about')->assertDontSee('hreflang');
        $this->get('/sitemap.xml')->assertDontSee('/en/about')->assertSee('/hakkimizda');
    }

    public function test_draft_unpublished_and_scheduled_content_is_not_public(): void
    {
        $this->page('Haberler', 'haberler', ['template' => 'news']);
        $this->page('Taslak sayfa', 'taslak-sayfa', ['published' => false]);
        $this->article('Yayındaki haber', 'yayindaki');
        $this->article('Taslak haber', 'taslak', ['published' => false]);
        $this->article('İleri tarihli haber', 'ileri', ['publish_start_date' => now()->addDay()]);
        $this->article('Dili kapalı haber', 'kapali', [], []);

        // Twill, hiç dil seçilmezse ilk dili açar; bilinçli olarak kapatılır.
        Article::query()->whereTranslation('title', 'Dili kapalı haber')->first()
            ->translations()->update(['active' => false]);

        $home = $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        app(PageRepository::class)->update($home->id, ['blocks' => [
            $this->block(1, 'latestnews', ['article_type' => 'all', 'count' => 6]),
        ]]);

        foreach (['/haberler', '/', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('/haberler/yayindaki')
                ->assertDontSee('taslak')
                ->assertDontSee('/haberler/ileri')
                ->assertDontSee('/haberler/kapali');
        }

        foreach (['/taslak-sayfa', '/haberler/taslak', '/haberler/ileri', '/haberler/kapali'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_unpublishing_removes_a_page_everywhere(): void
    {
        $page = $this->page('Kampanya', 'kampanya');
        $this->get('/kampanya')->assertOk();

        app(PageRepository::class)->updateBasic($page->id, ['published' => false]);

        $this->get('/kampanya')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/kampanya');
    }

    public function test_news_list_is_paginated_newest_first(): void
    {
        $this->publishSettings('icerik', ['news_per_page' => 3]);
        $this->page('Haberler', 'haberler', ['template' => 'news']);

        foreach (['birinci' => 4, 'ikinci' => 3, 'ucuncu' => 2, 'dorduncu' => 1] as $slug => $daysAgo) {
            $this->article("Haber $slug", $slug, ['publish_start_date' => now()->subDays($daysAgo)]);
        }

        $this->get('/haberler')->assertOk()->assertSeeInOrder(['Haber dorduncu', 'Haber ucuncu', 'Haber ikinci'])->assertDontSee('Haber birinci');
        $this->get('/haberler?page=2')->assertOk()->assertSee('Haber birinci')
            ->assertSee('<link rel="canonical" href="http://localhost/haberler?page=2">', false);
        $this->get('/haberler?page=9')->assertNotFound();
    }

    public function test_changed_address_redirects_once(): void
    {
        $page = $this->page('Ekip', 'ekip');
        app(PageRepository::class)->update($page->id, [
            'title' => ['tr' => 'Ekip'],
            'slug' => ['tr' => 'ekibimiz'],
            'languages' => [['value' => 'tr', 'published' => true], ['value' => 'en', 'published' => false]],
        ]);

        $this->get('/ekip?ref=1')->assertStatus(301)->assertRedirect('/ekibimiz?ref=1');
        $this->get('/ekibimiz')->assertOk();

        // Test istemcisi sondaki "/" işaretini sildiği için istek doğrudan verilir.
        $response = $this->app->handle(Request::create('http://localhost/ekibimiz/'));
        $this->assertSame([301, 'http://localhost/ekibimiz'], [$response->getStatusCode(), $response->headers->get('Location')]);
    }

    public function test_seo_fields_reach_the_head(): void
    {
        $this->page('Hizmetler', 'hizmetler', [
            'summary' => ['tr' => 'Özet metni'],
            'seo_title' => ['tr' => 'Özel SEO başlığı'],
            'seo_description' => ['tr' => 'Özel açıklama "tırnaklı"'],
        ]);
        $this->page('Sade', 'sade', ['summary' => ['tr' => 'Özet metni']]);

        $this->get('/hizmetler')
            ->assertSee('<title>Özel SEO başlığı</title>', false)
            ->assertSee('<meta name="description" content="Özel açıklama &quot;tırnaklı&quot;">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/hizmetler">', false)
            ->assertSee('property="og:title" content="Özel SEO başlığı"', false);
        $this->get('/sade')->assertSee('<meta name="description" content="Özet metni">', false);
        $this->get('/yok')->assertNotFound()->assertSee('content="noindex"', false);
    }

    public function test_only_production_is_open_to_search_engines(): void
    {
        $this->get('/robots.txt')->assertSee('Disallow: /')->assertDontSee('Sitemap:');

        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap: http://localhost/sitemap.xml');
    }
}
