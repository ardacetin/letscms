<?php

namespace Tests\Unit;

use App\Support\ExternalUrl;
use App\Support\RichText;
use App\Support\SitePath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SafeTextTest extends TestCase
{
    public function test_rich_text_keeps_editor_tags_and_drops_scripts(): void
    {
        $html = (string) RichText::render(
            '<h2 onclick="x()">Başlık</h2><script>alert(1)</script><ul><li>Bir</li></ul>'
            .'<a href="javascript:alert(1)">kötü</a><a href="/hizmetler">iyi</a><span style="color:red">renk</span>'
        );

        $this->assertStringContainsString('<h2>Başlık</h2>', $html);
        $this->assertStringContainsString('<li>Bir</li>', $html);
        $this->assertStringContainsString('href="/hizmetler"', $html);
        $this->assertStringContainsString('renk', $html);
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('style', $html);
    }

    public function test_external_urls_need_a_safe_scheme(): void
    {
        foreach (['https://example.com', 'mailto:a@example.com', 'tel:+90 212 000 00 00'] as $url) {
            $this->assertSame($url, ExternalUrl::clean($url));
        }

        foreach (['javascript:alert(1)', 'data:text/html,x', '//example.com', 'example.com', ''] as $url) {
            $this->assertNull(ExternalUrl::clean($url));
        }
    }

    public static function paths(): array
    {
        return [
            ['eski/sayfa/', '/eski/sayfa'],
            ['/çalışma?x=1#y', '/çalışma'],
            ['https://example.com/a', null],
            ['//example.com/a', null],
            ['/%2Fexample.com', null],
            ['/a/../admin', null],
            ['\\\\example.com', null],
            ["/a\r\nLocation: x", null],
            ['', null],
        ];
    }

    #[DataProvider('paths')]
    public function test_paths_stay_inside_the_site(string $input, ?string $expected): void
    {
        $this->assertSame($expected, SitePath::normalize($input));
    }
}
