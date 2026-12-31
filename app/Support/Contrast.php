<?php

namespace App\Support;

/** WCAG 2.2 göreli parlaklık ve kontrast oranı. */
class Contrast
{
    public static function ratio(string $first, string $second): float
    {
        $values = [self::luminance($first), self::luminance($second)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $parts = array_map(function (string $pair) {
            $value = hexdec($pair) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
    }
}
