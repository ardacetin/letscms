<?php

namespace App\Api;

/** Bir API anahtarının yapabilecekleri. Anahtar, sahibinin panel yetkisini hiçbir zaman aşmaz. */
enum Scope: string
{
    case ReadContent = 'content:read';
    case WriteContent = 'content:write';
    case PublishContent = 'content:publish';
    case ReadSettings = 'settings:read';
    case DraftSettings = 'settings:draft';

    public function label(): string
    {
        return match ($this) {
            self::ReadContent => __('Sayfa, haber ve görselleri okur (taslaklar dahil)'),
            self::WriteContent => __('Taslak oluşturur ve değiştirir, görsel yükler'),
            self::PublishContent => __('Yayımlar, yayından kaldırır, yayındaki içeriği değiştirir'),
            self::ReadSettings => __('Site ayarlarını okur (parolalar hariç)'),
            self::DraftSettings => __('Site ayarlarının taslağını değiştirir; yayımlayamaz'),
        };
    }
}
