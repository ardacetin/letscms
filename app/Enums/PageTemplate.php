<?php

namespace App\Enums;

enum PageTemplate: string
{
    case Standard = 'standard';
    case Home = 'home';
    case News = 'news';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Standard => __('Standart sayfa'),
            self::Home => __('Ana sayfa'),
            self::News => __('Haber listesi'),
            self::Contact => __('İletişim (formlu)'),
        };
    }

    /** Sitede yalnızca bir kez kullanılabilen şablonlar. */
    public function isUnique(): bool
    {
        return $this !== self::Standard;
    }

    /** Ana sayfanın adresi köktür, haber listesinin altında haberler durur; ikisi de ağaca girmez. */
    public function allowsHierarchy(): bool
    {
        return ! in_array($this, [self::Home, self::News], true);
    }
}
