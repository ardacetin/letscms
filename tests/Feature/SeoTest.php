<?php

namespace Tests\Feature;

use App\Models\Article;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Yapısal veri ve tarayıcı güvenliği başlıkları. */
class SeoTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    /** @return array<string, array> tür => düğüm */
    private function graph(string $path): array
    {
        $found = preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $this->get($path)->assertOk()->getContent(), $match);

        if (! $found) {
            return [];
        }

        $document = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $document['@context'] ?? null);

        return collect($document['@graph'])->keyBy('@type')->all();
    }

    public function test_structured_data_comes_from_the_panel_and_the_content(): void
    {
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $this->page('Haberler', 'haberler', ['template' => 'news']);
        $this->page('Hakkımızda', 'hakkimizda');
        $this->article('Tırnaklı "haber" </script><b>', 'haber', ['author_name' => 'Deniz Örnek']);
        $this->publishSettings('genel', ['name' => 'Örnek Vakfı', 'phone' => '0212 000 00 00', 'instagram_url' => 'https://www.instagram.com/ornek']);
        $this->publishSettings('seo', ['organization_type' => 'NGO']);

        $home = $this->graph('/');
        $this->assertSame(['Örnek Vakfı', '0212 000 00 00', ['https://www.instagram.com/ornek']], [$home['NGO']['name'], $home['NGO']['telephone'], $home['NGO']['sameAs']]);
        $this->assertSame($home['NGO']['@id'], $home['WebSite']['publisher']['@id']);
        $this->assertArrayNotHasKey('BreadcrumbList', $home);

        $this->assertSame(['Ana sayfa', 'Hakkımızda'], array_column($this->graph('/hakkimizda')['BreadcrumbList']['itemListElement'], 'name'));

        $news = $this->graph('/haberler/haber');
        $this->assertSame('Tırnaklı "haber" </script><b>', $news['NewsArticle']['headline']);
        $this->assertSame('Deniz Örnek', $news['NewsArticle']['author']['name']);
        $this->assertSame(Article::query()->sole()->publish_start_date->timestamp, strtotime($news['NewsArticle']['datePublished']));
        $this->assertSame('http://localhost/haberler/haber', $news['BreadcrumbList']['itemListElement'][2]['item']);
    }

    public function test_structured_data_can_be_turned_off_and_never_describes_hidden_pages(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->page('Gizli', 'gizli', ['noindex' => true]);
        $this->assertSame([], $this->graph('/gizli'));

        $this->draftSettings('seo', ['structured_data' => false]);
        $this->assertNotSame([], $this->graph('/hakkimizda'));
        $this->publishSettings('seo', ['structured_data' => false]);
        $this->assertSame([], $this->graph('/hakkimizda'));
    }

    public function test_every_response_carries_the_security_headers(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');

        foreach (['/hakkimizda', '/olmayan', '/robots.txt', '/admin/login'] as $path) {
            $response = $this->get($path);
            $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy');
            $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
            $response->assertHeaderMissing('Strict-Transport-Security');
        }

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('https://localhost/hakkimizda')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_only_our_own_scripts_run_unless_tag_manager_is_open(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->publishSettings('erisilebilirlik', ['enabled' => true]);
        $this->showAssets();

        $response = $this->get('/hakkimizda');
        $this->assertSame(1, preg_match("/script-src 'nonce-(\w{40})' 'strict-dynamic'/", $response->headers->get('Content-Security-Policy'), $nonce));
        preg_match_all('/<script(?![^>]*(?:nonce="'.$nonce[1].'"|application\/(?:ld\+)?json))[^>]*>/', $response->getContent(), $unsigned);
        $this->assertSame([], $unsigned[0]);
        $this->assertGreaterThan(1, substr_count($response->getContent(), 'nonce="'.$nonce[1]));

        $this->connectServices(['gtm_enabled' => true, 'gtm_id' => 'GTM-ABC1234']);
        $this->assertStringNotContainsString('script-src', $this->get('/hakkimizda')->headers->get('Content-Security-Policy'));
    }
}
