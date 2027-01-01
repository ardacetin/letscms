<?php

namespace App\Panel;

use App\Settings\Settings;
use App\Support\Contrast;

/** Panelin rengi: sitenin yayındaki marka rengi. Okunmayacak bir renk seçilmişse panel koyu griye döner. */
class Look
{
    private const INK = '#1d2126';

    public function __construct(private readonly Settings $settings) {}

    public function css(): string
    {
        $look = $this->settings->live('gorunum');
        $brand = $this->hex($look['color-brand'] ?? null);
        $brand = $brand !== null && Contrast::ratio($brand, '#ffffff') >= 3 ? $brand : self::INK;
        $text = $this->hex($look['color-on-brand'] ?? null);

        if ($text === null || Contrast::ratio($brand, $text) < 4.5) {
            $text = Contrast::ratio($brand, '#ffffff') >= 4.5 ? '#ffffff' : '#000000';
        }

        return ":root{--marka:$brand;--marka-yazi:$text}";
    }

    private function hex(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? strtolower($value) : null;
    }
}
