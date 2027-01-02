<?php

namespace App\WordPress;

/** Aynı sayfanın ayrı dillerdeki blok dizilerini, dilleri yan yana taşıyan tek diziye indirir. */
class Translations
{
    /**
     * @param  array<string, list<array>>  $versions  dil => bloklar; ilki ana dildir
     * @return list<array> "texts" alanları dil => metin olur
     */
    public static function merge(array $versions): array
    {
        $merged = null;

        foreach ($versions as $locale => $blocks) {
            $blocks = array_map(fn (array $block) => ['locales' => [$locale]] + self::translate($block, $locale), $blocks);
            $merged = $merged === null ? $blocks : self::join($merged, $blocks);
        }

        // Yalnızca bir dilde bulunan görsel, video ve form öteki dilde görünmez. Metin zaten yazıldığı dilde görünür.
        return array_map(function (array $block) use ($versions) {
            $locales = array_unique($block['locales']);
            unset($block['locales']);

            return count($versions) > 1 && count($locales) === 1 && ! in_array($block['type'], Converter::PLAIN, true) && ! self::wordsOnly($block) ? array_replace_recursive($block, ['plain' => ['only_locale' => reset($locales)]]) : $block;
        }, $merged ?? []);
    }

    private static function wordsOnly(array $block): bool
    {
        $plain = [$block, ...array_merge(...array_values($block['rows'] ?? []))];

        return in_array($block['type'], ['richtext', 'columns', 'accordion', 'quote', 'buttons', 'table'], true)
            && array_all($plain, fn (array $part) => ($part['medias'] ?? []) === [] && ! isset($part['plain']['video']));
    }

    /** Sırası tutan aynı türden bloklar birleşir; yalnızca bir dilde bulunan blok yerini korur. */
    private static function join(array $main, array $other): array
    {
        // Zemini veya görsel düzeni farklı bölümler birbirinin çevirisi değildir; birleşirse bir dil ötekinin görselini alır.
        $ground = fn (array $block) => [$block['plain']['ground'] ?? '', $block['plain']['ground_color'] ?? ''];
        $fits = fn (array $a, array $b) => $a['type'] === $b['type'] && self::shape($a) === self::shape($b) && $ground($a) === $ground($b)
            && ($a['texts'] !== [] || $a['rows'] !== [] || self::pictures($a) === self::pictures($b) && $a['plain'] === $b['plain']);
        $length = array_fill(0, count($main) + 1, array_fill(0, count($other) + 1, 0));

        for ($i = count($main) - 1; $i >= 0; $i--) {
            for ($j = count($other) - 1; $j >= 0; $j--) {
                $length[$i][$j] = $fits($main[$i], $other[$j]) ? 1 + $length[$i + 1][$j + 1] : max($length[$i + 1][$j], $length[$i][$j + 1]);
            }
        }

        $result = [];

        for ($i = $j = 0; $i < count($main) || $j < count($other);) {
            if ($i < count($main) && $j < count($other) && $fits($main[$i], $other[$j])) {
                $result[] = self::combine($main[$i++], $other[$j++]);
            } elseif ($j >= count($other) || $i < count($main) && $length[$i + 1][$j] >= $length[$i][$j + 1]) {
                $result[] = $main[$i++];
            } else {
                $result[] = $other[$j++];
            }
        }

        return $result;
    }

    private static function combine(array $main, array $other): array
    {
        isset($main['locales']) && $main['locales'] = [...$main['locales'], ...$other['locales']];

        foreach ($other['texts'] as $name => $texts) {
            $main['texts'][$name] = ($main['texts'][$name] ?? []) + $texts;
        }

        foreach ($other['files'] ?? [] as $role => $files) {
            $main['files'][$role] = ($main['files'][$role] ?? []) + $files;
        }

        foreach ($other['medias'] ?? [] as $role => $pictures) {
            foreach ($pictures as $index => $picture) {
                if (isset($main['medias'][$role][$index])) {
                    $main['medias'][$role][$index]['alt'] += $picture['alt'];
                    $main['medias'][$role][$index]['caption'] += $picture['caption'];
                }
            }
        }

        foreach ($other['rows'] ?? [] as $name => $rows) {
            foreach ($rows as $index => $row) {
                $main['rows'][$name][$index] = self::combine($main['rows'][$name][$index], $row);
            }
        }

        return $main;
    }

    private static function translate(array $block, string $locale): array
    {
        $block['texts'] = array_map(fn (string $text) => $text === '' ? [] : [$locale => $text], $block['texts'] ?? []);
        $block['files'] = array_map(fn (int $file) => [$locale => $file], $block['files'] ?? []);
        $block['medias'] = array_map(fn (array $pictures) => array_map(fn (array $picture) => [
            'id' => $picture['id'], 'alt' => array_filter([$locale => $picture['alt']]), 'caption' => array_filter([$locale => $picture['caption']]),
        ], $pictures), $block['medias'] ?? []);
        $block['rows'] = array_map(fn (array $rows) => array_map(fn (array $row) => self::translate($row, $locale), $rows), $block['rows'] ?? []);

        return $block;
    }

    /** @return array<mixed> satırların ve görsellerin sayısı */
    private static function shape(array $block): array
    {
        return [count(self::pictures($block)), array_map(fn (array $rows) => array_map(fn (array $row) => count(self::pictures($row)), $rows), $block['rows'] ?? [])];
    }

    /** @return list<int> */
    private static function pictures(array $block): array
    {
        return array_merge(...array_values(array_map(fn (array $pictures) => array_column($pictures, 'id'), $block['medias'])));
    }
}
