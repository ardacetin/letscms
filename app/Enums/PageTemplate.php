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
            self::Standard => 'Standart sayfa',
            self::Home => 'Ana sayfa',
            self::News => 'Haber listesi',
            self::Contact => 'İletişim (formlu)',
        };
    }

    /** Sitede yalnızca bir kez kullanılabilen şablonlar. */
    public function isUnique(): bool
    {
        return $this !== self::Standard;
    }
}
