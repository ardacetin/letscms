<?php

namespace App\Panel;

use App\Site\Site;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * Panelin dili içerik dilinden ayrıdır: İngilizce kullanan yönetici Türkçe siteyi yönetebilir.
 *
 * Panel metinleri kodda Türkçedir; İngilizceleri lang/en.json dosyasındadır. Çeviri işlevi
 * panelin dilini, app()->getLocale() ve içerik modelleri sitenin varsayılan dilini kullanır.
 * Site görünümü çizen kod app()->setLocale() çağırınca ikisi yeniden sitenin dilinde birleşir.
 */
final class PanelLanguage
{
    public const NAMES = ['tr' => 'Türkçe', 'en' => 'English'];

    public static function use(?string $language): void
    {
        $language = isset(self::NAMES[$language]) ? $language : 'tr';
        app()->setLocale(app(Site::class)->defaultLocale());

        app('translator')->setLocale($language);
        config([
            'twill.locale' => $language,
            'twill.admin_app_title_suffix' => __('Yönetim'),
            'translatable.locale' => app()->getLocale(),
        ]);
        Carbon::setLocale($language);
        CarbonImmutable::setLocale($language);
    }
}
