<?php

namespace App\Design;

/** site.json içindeki tema değerlerini denetler ve CSS değişkenlerine çevirir. */
class ThemeTokens
{
    private const PATTERNS = [
        'color' => '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i',
        'length' => '/^(?:0|-?\d*\.?\d+(?:px|rem|em|ch)|clamp\([\d.\s,+*\-a-z]+\))$/i',
        'number' => '/^\d*\.?\d+$/',
        'weight' => '/^[1-9]\d{2}$/',
    ];

    public static function isValid(string $name, mixed $value): bool
    {
        $type = config("designs.tokens.$name");

        if ($type === null || ! is_scalar($value)) {
            return false;
        }

        return $type === 'font'
            ? array_key_exists((string) $value, config('designs.fonts'))
            : preg_match(self::PATTERNS[$type], (string) $value) === 1;
    }

    /** @param array<string, scalar> $tokens yalnızca denetlenmiş değerler */
    public static function css(array $tokens): string
    {
        $lines = '';

        foreach ($tokens as $name => $value) {
            $lines .= '--'.$name.':'.(config("designs.tokens.$name") === 'font' ? config("designs.fonts.$value") : $value).';';
        }

        return $lines === '' ? '' : ':root{'.$lines.'}';
    }

    /**
     * Vite girdileri: temanın adıyla seçtiği yazı tipleri.
     *
     * @param  array<string, scalar>  $tokens
     * @return list<string>
     */
    public static function fontEntries(array $tokens): array
    {
        $fonts = array_unique(array_filter([$tokens['font-display'] ?? null, $tokens['font-body'] ?? null]));

        return array_values(array_map(
            fn (string $font) => "resources/css/fonts/$font.css",
            array_diff($fonts, ['system']),
        ));
    }
}
