<?php

namespace App\Support;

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

    /** "Tablo" bloğunun araç çubuğu. */
    public const TABLE_TOOLBAR = ['table', 'bold', 'italic', 'link', 'clean'];

    /** @var array<int, HtmlSanitizer> */
    private static array $sanitizers = [];

    public static function render(?string $html, bool $tables = false): HtmlString
    {
        if (blank($html) || trim(strip_tags($html)) === '') {
            return new HtmlString('');
        }

        return new HtmlString(self::sanitizer($tables)->sanitize($html));
    }

    private static function sanitizer(bool $tables): HtmlSanitizer
    {
        if (isset(self::$sanitizers[$tables])) {
            return self::$sanitizers[$tables];
        }

        $config = (new HtmlSanitizerConfig)
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->withMaxInputLength(200_000);

        foreach (['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'br'] as $tag) {
            $config = $config->allowElement($tag);
        }

        if ($tables) {
            foreach (['table', 'thead', 'tbody', 'tr'] as $tag) {
                $config = $config->allowElement($tag);
            }

            $config = $config->allowElement('th', ['colspan', 'rowspan'])->allowElement('td', ['colspan', 'rowspan']);
        }

        // Düzenleyicinin renk/sınıf için eklediği sarmalayıcılar düşer, metin kalır.
        foreach (['span', 'div', 'u', 's'] as $tag) {
            $config = $config->blockElement($tag);
        }

        return self::$sanitizers[$tables] = new HtmlSanitizer($config);
    }
}
