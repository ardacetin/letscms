<?php

/*
 * Tek kurulum = tek site. Değerler kurulum başlangıcı içindir; panelde yayımlanan ayar
 * bunların yerine geçer (App\Settings\Runtime). Müşteri adı, alan adı
 * veya iletişim bilgisi bu dosyaya yazılmaz.
 */
return [
    // resources/sites/<key>/ dizinini seçer. Tanımsız ya da geçersizse site açılmaz.
    'key' => env('SITE_KEY'),

    // İlk kurulumdaki site adı. Sonrası panelde, Genel ayarlar bölümündedir.
    'name' => env('APP_NAME', 'Web sitesi'),

    // Site dizinlerinin kökü (testler değiştirebilir).
    'path' => resource_path('sites'),

    // İçerik dili. Panel dili değildir; panel dili config/twill.php içindedir.
    'default_locale' => 'tr',

    // "Haber listesi" şablonlu bir sayfa yoksa haber adreslerinde kullanılan taban.
    'news_base' => [
        'tr' => 'haberler',
        'en' => 'news',
    ],

    // Ziyaretçiye gösterilen saatler. Panelden değiştirilir; kayıtlar app.timezone ile durur.
    'timezone' => 'Europe/Istanbul',

    'contact' => [
        // İlk kurulumdaki formun alıcısı. Sonrası panelde, Formlar bölümündedir.
        'recipient' => env('CONTACT_RECIPIENT'),
        // IP başına 10 dakikadaki en fazla gönderim.
        'rate_limit' => (int) env('CONTACT_RATE_LIMIT', 5),
    ],

    // İçerik adresi veya yönlendirme kaynağı/hedefi olamayacak ilk adres bölümleri.
    // Panel yolu ve ek diller çalışma anında eklenir.
    'reserved_segments' => [
        'admin', 'api', 'img', 'storage', 'build', 'assets', 'form', 'tercih', 'up',
        'sitemap.xml', 'robots.txt', 'favicon.ico', 'index.php',
    ],
];
