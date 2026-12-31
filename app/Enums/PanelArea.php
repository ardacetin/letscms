<?php

namespace App\Enums;

/** Panel menüsünün bölümleri. Yetkiler bu bölümler üzerinden verilir. */
enum PanelArea: string
{
    case General = 'genel';
    case Appearance = 'gorunum';
    case Content = 'icerik';
    case Menus = 'menuler';
    case Tools = 'araclar';
    case Privacy = 'gizlilik';
    case Integrations = 'entegrasyonlar';
    case Forms = 'formlar';
    case Seo = 'seo';
    case Administration = 'yonetim';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Genel ayarlar',
            self::Appearance => 'Görünüm',
            self::Content => 'İçerik',
            self::Menus => 'Menüler',
            self::Tools => 'Site araçları',
            self::Privacy => 'Gizlilik ve çerezler',
            self::Integrations => 'Entegrasyonlar',
            self::Forms => 'Formlar ve e-posta',
            self::Seo => 'SEO ve yönlendirmeler',
            self::Administration => 'Kullanıcılar ve geçmiş',
        };
    }

    /** Kullanıcı ve yetki yönetimi başka role devredilemez; yetki yükseltmeyi önler. */
    public function delegable(): bool
    {
        return $this !== self::Administration;
    }
}
