<?php

namespace Tests\Feature;

use App\Support\Svg;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SvgTest extends TestCase
{
    private const NS = 'xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"';

    public function test_drawing_survives(): void
    {
        $svg = Svg::clean('<?xml version="1.0"?><!-- üretici --><svg '.self::NS.' viewBox="0 0 120 40"><title>Logo</title><defs><linearGradient id="a"><stop offset="0" stop-color="#f00"/></linearGradient>'
            .'<style>.b{fill:url(#a)}</style></defs><path class="b" style="fill:url(#a)" d="M0 0h10v10z"/><use xlink:href="#a"/><image href="data:image/png;base64,iVBORw0KGgo=" width="1" height="1"/></svg>');

        $this->assertSame([120, 40], [$svg['width'], $svg['height']]);

        foreach (['linearGradient', '.b{fill:url(#a)}', 'style="fill:url(#a)"', 'd="M0 0h10v10z"', 'xlink:href="#a"', 'data:image/png', 'width="120"'] as $kept) {
            $this->assertStringContainsString($kept, $svg['content']);
        }

        $this->assertStringNotContainsString('üretici', $svg['content']);
        $this->assertStringStartsWith('<svg', $svg['content']);
    }

    #[DataProvider('dangers')]
    public function test_everything_but_the_drawing_is_removed(string $danger, string $trace): void
    {
        $svg = Svg::clean('<svg '.self::NS.' width="10" height="10"><rect width="10" height="10"/>'.$danger.'</svg>');

        $this->assertNotNull($svg);
        $this->assertStringContainsString('<rect', $svg['content']);
        $this->assertStringNotContainsStringIgnoringCase($trace, $svg['content']);
    }

    public static function dangers(): array
    {
        return [
            'betik' => ['<script>alert(1)</script>', 'alert'],
            'dış betik' => ['<script href="https://kotu.example/a.js"/>', 'kotu'],
            'başka ad alanında betik' => ['<x:script xmlns:x="http://www.w3.org/1999/xhtml">alert(1)</x:script>', 'alert'],
            'olay' => ['<g onload="alert(1)"/>', 'alert'],
            'büyük harfli olay' => ['<g onLoad="alert(1)"/>', 'alert'],
            'html' => ['<foreignObject><iframe xmlns="http://www.w3.org/1999/xhtml" src="https://kotu.example"/></foreignObject>', 'kotu'],
            'betikli bağlantı' => ['<a xlink:href="javascript:alert(1)"><circle r="2"/></a>', 'alert'],
            'bağlantı içinde betik' => ['<a><script>alert(1)</script></a>', 'alert'],
            'dış görsel' => ['<image href="https://kotu.example/iz.png"/>', 'kotu'],
            'svg gömen görsel' => ['<image href="data:image/svg+xml;base64,PHN2Zy8+"/>', 'PHN2Zy8'],
            'dış kullanım' => ['<use href="https://kotu.example/a.svg#x"/>', 'kotu'],
            'adresi değiştiren canlandırma' => ['<set attributeName="href" to="javascript:alert(1)"/>', 'alert'],
            'stilde dış adres' => ['<rect style="fill:url(https://kotu.example/x)"/>', 'kotu'],
            'nitelikte dış adres' => ['<rect fill="url(//kotu.example/x#a)"/>', 'kotu'],
            'stil sayfasında içe aktarma' => ['<style>@import "https://kotu.example/x.css"; .a{fill:red}</style>', 'kotu'],
            'kaçışla gizlenen adres' => ['<style>.a{fill:\75rl(https://kotu.example/x)}</style>', 'kotu'],
            'yarım kalan adres' => ['<style>.a{fill:url("https://kotu.example/x</style>', 'kotu'],
        ];
    }

    public function test_unreadable_files_are_refused(): void
    {
        foreach ([
            '', 'düz metin', '<html><body/></html>', '<svg '.self::NS.'><rect></svg>', '<svg '.self::NS.'/>', '<?php echo 1;',
            '<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg '.self::NS.'><text>&x;</text></svg>',
            '<!DOCTYPE svg [<!ENTITY a "aaaaaaaaaa"><!ENTITY b "&a;&a;&a;">]><svg '.self::NS.'><text>&b;</text></svg>',
            '<!DOCTYPE svg [<!ENTITY a "aaaaaaaaaa">]><svg '.self::NS.'><text>'.str_repeat('&a;', 500).'</text></svg>',
        ] as $source) {
            $this->assertNull(Svg::clean($source), $source);
        }
    }

    public function test_illustrator_files_with_entities_are_read(): void
    {
        $svg = Svg::clean('<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd" [ <!ENTITY ns_svg "http://www.w3.org/2000/svg"> ]>'
            .'<svg xmlns="&ns_svg;" width="100%" viewBox="0 0 50 25"><rect width="5" height="5"/></svg>');

        $this->assertSame([50, 25], [$svg['width'], $svg['height']]);
        $this->assertStringNotContainsString('DOCTYPE', $svg['content']);
    }
}
