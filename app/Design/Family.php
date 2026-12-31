<?php

namespace App\Design;

/** Tasarım kütüphanesinin dört ailesi. */
enum Family: string
{
    case Header = 'header';
    case Footer = 'footer';
    case Hero = 'hero';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Header => 'Üst menü',
            self::Footer => 'Alt bilgi',
            self::Hero => 'Açılış alanı',
            self::Card => 'Haber kartı',
        };
    }

    /** Üst menü ve alt bilgiyi tema belirler; diğerlerini editör izin verilenler içinden seçer. */
    public function chosenByEditor(): bool
    {
        return $this === self::Hero || $this === self::Card;
    }
}
