<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Illuminate\Support\HtmlString;

/**
 * Düzenleyicinin tablosunu erişilebilir ve dar ekranda kaydırılabilir hâle getirir:
 * başlık satırı <thead> olur, başlık hücreleri kapsamını taşır, sayı sütunları sona yaslanır.
 */
class RichTextTable
{
    private const NUMBER = '/^(?=.*\d)[\d\s.,:+\-–−%‰₺$€£()\/]*(TL|USD|EUR|GBP)?$/u';

    public static function render(?string $html, string $label, bool $columnHeaders = true, bool $rowHeaders = false): HtmlString
    {
        $html = RichText::render($html, tables: true)->toHtml();

        if ($html === '') {
            return new HtmlString('');
        }

        $document = HTMLDocument::createFromString("<!doctype html><meta charset=utf-8><body>$html", LIBXML_NOERROR);

        foreach (iterator_to_array($document->querySelectorAll('table')) as $table) {
            self::rebuild($table, $label === '' ? __('site.table') : $label, $columnHeaders, $rowHeaders);
        }

        // Düzenleyici tablonun çevresinde boş paragraf bırakır.
        foreach (iterator_to_array($document->querySelectorAll('body > p')) as $paragraph) {
            trim($paragraph->textContent) === '' && $paragraph->remove();
        }

        return new HtmlString(trim($document->body->innerHTML));
    }

    private static function rebuild(Element $table, string $label, bool $columnHeaders, bool $rowHeaders): void
    {
        $document = $table->ownerDocument;
        $rows = array_map(fn (Element $row) => self::elements($row), iterator_to_array($table->querySelectorAll('tr')));
        $rows = array_values(array_filter($rows, fn (array $cells) => trim(implode('', array_map(fn (Element $cell) => $cell->textContent, $cells))) !== ''));

        if ($rows === []) {
            $table->remove();

            return;
        }

        $merged = array_any(array_merge(...$rows), fn (Element $cell) => (int) $cell->getAttribute('colspan') > 1 || (int) $cell->getAttribute('rowspan') > 1);

        if (! $merged) {
            // Düzenleyici üç sütunla başlar; hiç doldurulmayan sütun sitede yer kaplamasın.
            $filled = array_filter(array_keys($rows[0]), fn (int $column) => array_any($rows, fn (array $cells) => isset($cells[$column]) && trim($cells[$column]->textContent) !== ''));
            $rows = array_map(fn (array $cells) => array_values(array_intersect_key($cells, array_flip($filled))), $rows);
        }

        $isHead = $columnHeaders && count($rows) > 1;
        $body = $isHead ? array_slice($rows, 1) : $rows;
        $numeric = [];

        foreach ($merged ? [] : array_keys($rows[0]) as $column) {
            $values = array_filter(array_map(fn (array $cells) => trim(($cells[$column] ?? null)?->textContent ?? ''), $body), fn (string $value) => $value !== '');
            $numeric[$column] = $values !== [] && array_all($values, fn (string $value) => preg_match(self::NUMBER, $value) === 1);
        }

        $new = $document->createElement('table');
        $head = $isHead ? $new->appendChild($document->createElement('thead')) : null;
        $tbody = $new->appendChild($document->createElement('tbody'));

        foreach ($rows as $index => $cells) {
            $inHead = $isHead && $index === 0;
            $row = ($inHead ? $head : $tbody)->appendChild($document->createElement('tr'));

            foreach ($cells as $column => $cell) {
                $scope = $inHead ? 'col' : ($rowHeaders && $column === 0 ? 'row' : null);
                $built = $row->appendChild($document->createElement($scope === null ? 'td' : 'th'));
                $scope === null || $built->setAttribute('scope', $scope);
                ($numeric[$column] ?? false) && $built->setAttribute('class', 'number');

                foreach (['colspan', 'rowspan'] as $span) {
                    (int) $cell->getAttribute($span) > 1 && $built->setAttribute($span, (string) min(100, (int) $cell->getAttribute($span)));
                }

                $built->innerHTML = self::content($cell);
            }
        }

        $scroll = $document->createElement('div');

        foreach (['class' => 'table-scroll', 'role' => 'region', 'tabindex' => '0', 'aria-label' => $label] as $name => $value) {
            $scroll->setAttribute($name, $value);
        }

        $scroll->appendChild($new);
        $table->replaceWith($scroll);
    }

    /** Düzenleyici her hücreyi paragrafa sarar; tek paragrafın sarması kaldırılır. */
    private static function content(Element $cell): string
    {
        $paragraphs = self::elements($cell);

        return count($paragraphs) === 1 && $paragraphs[0]->localName === 'p' ? $paragraphs[0]->innerHTML : $cell->innerHTML;
    }

    /** @return list<Element> */
    private static function elements(Element $parent): array
    {
        return array_values(array_filter(iterator_to_array($parent->childNodes), fn (Node $node) => $node instanceof Element));
    }
}
