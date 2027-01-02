<?php

namespace App\WordPress;

use Dom\Element;
use Dom\HTMLDocument;
use Throwable;

/**
 * Elementor, Divi, WPBakery ve Gutenberg zemin rengini ve sütun genişliğini çoğu zaman öğeye değil stil
 * dosyasına yazar. Düzeni belirleyen kurallar burada öğenin kendi "style" özniteliğine indirilir; Layout onu okur.
 */
class Stylesheet
{
    private const NEEDED = '/^(background|background-color|background-image|text-align|--width|width|flex-basis)$/';

    /** Kurallar sayfanın dış kabuğunu da yazar; içerik tek başına okunduğu için kabuk atılır. */
    private const SHELL = '/^(?:(?:html|body|:root|#page-container|#et-boc|\.et-db|\.et-l|\.elementor-kit-\d+|\.editor-styles-wrapper|body\.[\w-]+)\s+)+/';

    private const RULES = 20000;

    public static function apply(string $html, string $css): string
    {
        $rules = self::rules($css);

        if ($rules === []) {
            return $html;
        }

        $document = HTMLDocument::createFromString("<!doctype html><meta charset=utf-8><body>$html", LIBXML_NOERROR);
        $body = $document->body;
        $styles = new \SplObjectStorage;

        foreach ($rules as [$selector, $declarations]) {
            try {
                $found = $body->querySelectorAll($selector);
            } catch (Throwable) {
                continue;
            }

            foreach ($found as $element) {
                $styles[$element] = array_merge($styles->contains($element) ? $styles[$element] : [], $declarations);
            }
        }

        foreach ($styles as $element) {
            self::write($element, $styles[$element]);
        }

        return $body->innerHTML;
    }

    /** @param array<string, string> $declarations */
    private static function write(Element $element, array $declarations): void
    {
        $class = (string) $element->getAttribute('class');

        // Genişlik yalnızca sütunlarda düzeni anlatır; başka öğede süs ölçüsüdür.
        if (! preg_match('/(?<![\w-])(e-con|elementor-column|wp-block-column|et_pb_column)(?![\w-])/', $class)) {
            unset($declarations['width'], $declarations['--width'], $declarations['flex-basis']);
        }

        // Sütunun zeminini içindeki kutu taşır.
        if (preg_match('/(?<![\w-])(elementor-element-populated|elementor-widget-wrap|vc_column-inner)(?![\w-])/', $class)) {
            $element = $element->closest('.elementor-column,.wpb_column') ?? $element;
        }

        $targets = [$element];

        if (isset($declarations['text-align'])) {
            array_push($targets, ...iterator_to_array($element->querySelectorAll('h1,h2,h3,h4,h5,h6,p')));
        }

        foreach ($targets as $index => $target) {
            $own = (string) $target->getAttribute('style');
            $added = $index === 0 ? $declarations : ['text-align' => $declarations['text-align']];
            $text = implode('', array_map(fn (string $name, string $value) => preg_match('/(?<![\w-])'.preg_quote($name, '/').'\s*:/', $own) ? '' : "$name: $value; ", array_keys($added), $added));
            $text === '' || $target->setAttribute('style', $text.$own);
        }
    }

    /** @return list<array{string, array<string, string>}> seçici ve düzeni belirleyen bildirimler */
    private static function rules(string $css): array
    {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);

        // Masaüstü görünümü alınır: dar ekran kuralları atılır, geniş ekran kuralları açılır.
        $css = (string) preg_replace_callback('/@([\w-]+)([^{};]*)(\{(?:[^{}]++|(?3))*+\}|;)/', fn (array $block) => $block[1] === 'media' && ! preg_match('/max-width|print|prefers|hover|orientation/', $block[2])
            && (! preg_match('/min-width:\s*(\d+)/', $block[2], $width) || $width[1] <= 1300) ? substr($block[3], 1, -1) : '', $css);

        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);
        $variables = $rules = [];

        foreach ($matches as [, , $body]) {
            preg_match_all('/(--[\w-]+)\s*:\s*([^;]+)/', $body, $found, PREG_SET_ORDER);

            foreach ($found as [, $name, $value]) {
                $variables[$name] ??= trim($value);
            }
        }

        foreach (array_slice($matches, 0, self::RULES) as [, $selectors, $body]) {
            $declarations = [];

            foreach (preg_split('/;(?![^(]*\))/', $body) ?: [] as $line) {
                [$name, $value] = array_map(trim(...), explode(':', $line, 2)) + ['', ''];

                if (preg_match(self::NEEDED, $name) && $value !== '') {
                    $declarations[$name] = self::value($value, $variables);
                }
            }

            if ($declarations === []) {
                continue;
            }

            foreach (preg_split('/,(?![^(]*\))/', $selectors) ?: [] as $selector) {
                $selector = (string) preg_replace(self::SHELL, '', trim($selector));

                // Üzerine gelme ve süs katmanları ile bütün sitenin genel kuralları düzeni anlatmaz.
                if (str_contains($selector, '.') && ! preg_match('/::|:(hover|focus|active|before|after|visited)/', $selector)) {
                    $rules[] = [$selector, $declarations];
                }
            }
        }

        return $rules;
    }

    /** @param array<string, string> $variables */
    private static function value(string $value, array $variables): string
    {
        $value = trim((string) preg_replace('/!\s*important/', '', $value));

        for ($step = 0; $step < 5 && str_contains($value, 'var('); $step++) {
            $value = (string) preg_replace_callback('/var\(\s*(--[\w-]+)\s*(?:,\s*([^()]*(?:\([^()]*\))?[^()]*))?\)/', fn (array $match) => $variables[$match[1]] ?? trim($match[2] ?? ''), $value);
        }

        return trim($value);
    }
}
