<?php

/*
 * İçerik dilleri. "locales" değeri açılışta etkin sitenin site.json dosyasından
 * doldurulur (App\Site\Site). Yedek dil bilinçli olarak kapalıdır: çevirisi
 * olmayan bir alan başka dildeki metinle doldurulmaz.
 */
return [
    'locales' => ['tr'],
    'locale_separator' => '-',
    'locale' => null,
    'use_fallback' => false,
    'use_property_fallback' => false,
    'fallback_locale' => 'tr',
    'translation_suffix' => 'Translation',
    'locale_key' => 'locale',
    'to_array_always_loads_translations' => true,
];
