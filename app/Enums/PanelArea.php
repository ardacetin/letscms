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
    case Entries = 'yanitlar';
    case Seo = 'seo';
    case Administration = 'yonetim';

    public function label(): string
    {
        return match ($this) {
            self::General => __('Genel ayarlar'),
            self::Appearance => __('Görünüm'),
            self::Content => __('İçerik'),
            self::Menus => __('Menüler'),
            self::Tools => __('Site araçları'),
            self::Privacy => __('Gizlilik ve çerezler'),
            self::Integrations => __('Entegrasyonlar'),
            self::Forms => __('Formlar'),
            self::Entries => __('Form yanıtları'),
            self::Seo => __('SEO ve yönlendirmeler'),
            self::Administration => __('Kullanıcılar ve geçmiş'),
        };
    }

    /** Kullanıcı ve yetki yönetimi başka role devredilemez; yetki yükseltmeyi önler. */
    public function delegable(): bool
    {
        return $this !== self::Administration;
    }
}
