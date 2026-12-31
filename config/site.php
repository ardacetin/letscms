<?php

/*
 * Tek kurulum = tek site. Değerler .env içinden okunur; müşteri adı, alan adı
 * veya iletişim bilgisi bu dosyaya yazılmaz.
 */
return [
    // resources/sites/<key>/ dizinini seçer. Tanımsız ya da geçersizse site açılmaz.
    'key' => env('SITE_KEY'),

    // Site dizinlerinin kökü (testler değiştirebilir).
    'path' => resource_path('sites'),

    // İçerik dili. Panel dili değildir; panel dili config/twill.php içindedir.
    'default_locale' => 'tr',

    // Tarihler veritabanında UTC tutulur, sitede bu saat dilimiyle gösterilir.
    'timezone' => env('SITE_TIMEZONE', 'Europe/Istanbul'),

    // "Haber listesi" şablonlu bir sayfa yoksa haber adreslerinde kullanılan taban.
    'news_base' => [
        'tr' => 'haberler',
        'en' => 'news',
    ],

    'news_per_page' => 9,

    'contact' => [
        'recipient' => env('CONTACT_RECIPIENT'),
        // IP başına 10 dakikadaki en fazla gönderim.
        'rate_limit' => (int) env('CONTACT_RATE_LIMIT', 5),
    ],

    // İçerik adresi veya yönlendirme kaynağı/hedefi olamayacak ilk adres bölümleri.
    // Panel yolu ve ek diller çalışma anında eklenir.
    'reserved_segments' => [
        'admin', 'img', 'storage', 'build', 'assets', 'form', 'up',
        'sitemap.xml', 'robots.txt', 'favicon.ico', 'index.php',
    ],
];
