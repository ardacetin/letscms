<?php

namespace App\Support;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * SVG bir belgedir; betik ve dış istek taşıyabilir. Dosya olduğu gibi saklanmaz: yalnızca çizim için
 * gereken öğeler ve değerler yeniden yazılır. Çizim olmayan veya bozuk dosya null döner.
 */
class Svg
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    private const NAMESPACE = 'http://www.w3.org/2000/svg';

    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'switch', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textPath', 'image', 'linearGradient', 'radialGradient', 'stop', 'pattern', 'clipPath', 'mask', 'marker', 'style', 'filter',
        'feBlend', 'feColorMatrix', 'feComponentTransfer', 'feComposite', 'feConvolveMatrix', 'feDiffuseLighting', 'feDisplacementMap', 'feDistantLight',
        'feDropShadow', 'feFlood', 'feFuncA', 'feFuncB', 'feFuncG', 'feFuncR', 'feGaussianBlur', 'feMerge', 'feMergeNode', 'feMorphology', 'feOffset',
        'fePointLight', 'feSpecularLighting', 'feSpotLight', 'feTile', 'feTurbulence',
    ];

    /** @return array{content: string, width: int, height: int}|null */
    public static function clean(string $source): ?array
    {
        if (strlen($source) > self::MAX_BYTES) {
            return null;
        }

        $source = self::withoutDoctype($source);

        if (trim($source) === '') {
            return null;
        }

        $document = new DOMDocument;
        $errors = libxml_use_internal_errors(true);

        try {
            $read = $document->loadXML($source, LIBXML_NONET | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($errors);
        }

        $root = $document->documentElement;

        if (! $read || $document->doctype !== null || $root?->localName !== 'svg' || ! in_array($root->namespaceURI, [self::NAMESPACE, null], true)) {
            return null;
        }

        $root->namespaceURI ?? $root->setAttribute('xmlns', self::NAMESPACE);
        self::element($root);
        [$width, $height] = self::size($root);
        $content = $document->saveXML($root);

        return $content === false || $root->childElementCount === 0 ? null : ['content' => $content, 'width' => $width, 'height' => $height];
    }

    /** Çizim programları ad alanlarını DOCTYPE içinde tanımlar; iç içe tanım ve dış varlık hiç okunmaz. */
    private static function withoutDoctype(string $source): string
    {
        if (! preg_match('/<!DOCTYPE[^>\[]*(\[.*?\]\s*)?>/is', $source, $doctype)) {
            return $source;
        }

        preg_match_all('/<!ENTITY\s+([\w.\-]{1,40})\s+"([^"&%<]{0,200})"\s*>/', $doctype[0], $entities, PREG_SET_ORDER);
        $names = array_map(fn (array $entity) => "&$entity[1];", array_slice($entities, 0, 30));
        $values = array_map(fn (array $entity) => $entity[2], array_slice($entities, 0, 30));
        $source = str_replace($doctype[0], '', $source);

        // Kısa bir dosyanın bellekte büyümesi için tanımlar binlerce kez kullanılabilir.
        $uses = array_sum(array_map(fn (string $name) => substr_count($source, $name), $names));

        return $uses > 200 ? '' : str_replace($names, $values, $source);
    }

    private static function element(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            self::allowed($element, $attribute) || $element->removeAttributeNode($attribute);
        }

        foreach (iterator_to_array($element->childNodes) as $child) {
            self::child($element, $child);
        }
    }

    private static function child(DOMElement $parent, DOMNode $child): void
    {
        if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
            return;
        }

        if (! $child instanceof DOMElement) {
            $parent->removeChild($child);

            return;
        }

        $known = in_array($child->namespaceURI, [self::NAMESPACE, null], true);

        // Bağlantının kendisi kalkar, içindeki çizim kalır.
        if ($known && $child->localName === 'a') {
            foreach (iterator_to_array($child->childNodes) as $inner) {
                $parent->insertBefore($inner, $child);
                self::child($parent, $inner);
            }

            $parent->removeChild($child);

            return;
        }

        if (! $known || ! in_array($child->localName, self::ELEMENTS, true)) {
            $parent->removeChild($child);

            return;
        }

        if ($child->localName === 'style') {
            $css = self::css($child->textContent);
            $child->textContent = $css ?? '';
        }

        self::element($child);
    }

    private static function allowed(DOMElement $element, DOMAttr $attribute): bool
    {
        $name = $attribute->localName;
        $value = trim($attribute->value);

        if ($name === 'href') {
            return str_starts_with($value, '#')
                || $element->localName === 'image' && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=\s]+$#', $value) === 1;
        }

        if ($attribute->prefix !== '' && $attribute->prefix !== 'xml' || $name === 'base' || str_starts_with(strtolower($name), 'on')) {
            return false;
        }

        return self::css($value) === $value;
    }

    /** Dışarıdan dosya çağıran kurallar çıkarılır; kaçış karakteriyle gizlenmiş içerik hiç alınmaz. */
    private static function css(string $css): ?string
    {
        $css = preg_replace('#/\*.*?\*/#s', '', $css);

        if (str_contains($css, '\\') || preg_match('/javascript:|expression\s*\(|-moz-binding|behavior\s*:|image-set\s*\(|@namespace/i', $css)) {
            return null;
        }

        $css = preg_replace('/@import[^;]*(;|$)/i', '', $css);

        return preg_replace('/url\(\s*(?!["\']?\s*#)[^)]*\)?/i', 'none', $css);
    }

    /** @return array{int, int} */
    private static function size(DOMElement $root): array
    {
        $number = fn (string $value): float => preg_match('/^\s*(\d+(?:\.\d+)?)\s*(px)?\s*$/', $value, $match) ? (float) $match[1] : 0.0;
        $box = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox')));
        [$boxWidth, $boxHeight] = count($box) === 4 ? [(float) $box[2], (float) $box[3]] : [0.0, 0.0];
        $width = $number($root->getAttribute('width'));
        $height = $number($root->getAttribute('height'));

        if ($boxWidth <= 0 || $boxHeight <= 0) {
            [$boxWidth, $boxHeight] = $width > 0 && $height > 0 ? [$width, $height] : [300.0, 150.0];
            $root->setAttribute('viewBox', "0 0 $boxWidth $boxHeight");
        }

        $width = $width ?: ($height > 0 ? $height * $boxWidth / $boxHeight : $boxWidth);
        $height = $height ?: $width * $boxHeight / $boxWidth;

        // Yalnızca yüzdesi yazılan çizim tarayıcıda 300 × 150 sayılır; gerçek oranı yazılır.
        $root->setAttribute('width', (string) round($width, 2));
        $root->setAttribute('height', (string) round($height, 2));

        // Küçük simgeler listelerde seçilebilsin diye en az bir piksel, kütüphane alanına sığsın diye en çok 20.000.
        return [(int) min(20000, max(1, round($width))), (int) min(20000, max(1, round($height)))];
    }
}
