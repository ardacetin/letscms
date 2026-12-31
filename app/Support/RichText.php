<?php

namespace App\Support;

use A17\Twill\Facades\TwillUtil;
use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Editör metnini, düzenleyicide sunulan etiketlerle sınırlayarak basar. */
class RichText
{
    public const TOOLBAR = [
        ['header' => [2, 3, false]],
        'bold',
        'italic',
        ['list' => 'bullet'],
        ['list' => 'ordered'],
        'link',
        'clean',
    ];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function render(?string $html): HtmlString
    {
        if (blank($html) || trim(strip_tags($html)) === '') {
            return new HtmlString('');
        }

        return new HtmlString(self::sanitizer()->sanitize(TwillUtil::parseInternalLinks($html)));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->withMaxInputLength(200_000);

        foreach (['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'br'] as $tag) {
            $config = $config->allowElement($tag);
        }

        // Düzenleyicinin renk/sınıf için eklediği sarmalayıcılar düşer, metin kalır.
        foreach (['span', 'div', 'u', 's'] as $tag) {
            $config = $config->blockElement($tag);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
