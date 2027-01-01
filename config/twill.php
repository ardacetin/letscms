<?php

use App\Support\Document;

// Yalnızca Twill varsayılanlarından ayrılan değerler. Kalanı pakette tanımlıdır.
return [
    'admin_app_path' => trim(env('ADMIN_APP_PATH', 'admin'), '/'),
    'admin_app_title_suffix' => '',

    // Panel dili. İçerik dili için config/translatable.php ve site.json'a bakın.
    'locale' => 'tr',
    'fallback_locale' => 'en',
    'available_user_locales' => ['tr', 'en'],

    'publish_date_24h' => true,
    'publish_date_format' => 'd.m.Y H:i',
    'publish_date_display_format' => 'DD.MM.YYYY HH:mm',

    'enabled' => [
        // Eski ayar uçlarını /admin/settings/* kapatır. Site ayarları ayrı,
        // yalnızca yöneticiye açık bir modüldür.
        'settings' => false,
        'file-library' => true,
        'buckets' => false,
        'site-link' => true,
        'users-management' => true,
        'media-library' => true,
        'block-editor' => true,
        // Açılış ekranı routes/twill.php içindeki Özet sayfasıdır.
        'dashboard' => false,
        'search' => true,
        'activitylog' => true,
    ],

    'media_library' => [
        // SVG betik taşıyabilir; yüklenen dosya App\Support\Svg ile yalnızca çizime indirilip saklanır.
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'],
        // Dosya adından üretilen alternatif metin erişilebilirliğe zarar verir.
        'init_alt_text_from_filename' => false,
        'filesize_limit' => (int) env('MEDIA_LIBRARY_FILESIZE_LIMIT', 16),
        'translatable_metadatas_fields' => ['alt_text', 'caption'],
    ],

    // Kabul edilen türlerin içerik denetimi DocumentUploadRequest'tedir.
    'file_library' => [
        'allowed_extensions' => array_keys(Document::TYPES),
        'filesize_limit' => (int) env('FILE_LIBRARY_FILESIZE_LIMIT', 16),
        // Silinen veya yenisiyle değiştirilen belge eski adresinden de açılmasın.
        'cascade_delete' => true,
    ],

    'glide' => [
        // İmzasız istekle rastgele boyutta görsel üretilmesini engeller.
        'use_signed_urls' => true,
        'sign_key' => env('GLIDE_SIGN_KEY', env('APP_KEY')),
        'default_params' => ['fm' => 'webp', 'q' => '80', 'fit' => 'max'],
        // Çizim her boyutta nettir; görsel işleyiciden geçmeden sunulur.
        'original_media_for_extensions' => ['.svg', '.SVG'],
        'social_default_params' => ['fm' => 'jpg', 'w' => 1200, 'h' => 630, 'fit' => 'crop'],
    ],

    'block_editor' => [
        'block_single_layout' => 'layouts.block',
        'use_twill_blocks' => [],
        // Belge seçilebilen alanların adları; listede olmayan alanın dosyası kaydedilmez.
        'files' => ['document', 'link_file'],
        'crops' => [
            'image' => [
                'default' => [
                    ['name' => 'default', 'ratio' => 4 / 3, 'minValues' => ['width' => 800, 'height' => 600]],
                ],
            ],
        ],
        'directories' => [
            'source' => [
                // Bloklar app/View/Components/Twill/Blocks altındaki sınıflardır;
                // Twill'in örnek blokları yüklenmez.
                'blocks' => [],
                'repeaters' => [],
                'icons' => [
                    base_path('vendor/area17/twill/frontend/icons'),
                ],
            ],
            'destination' => [
                'make_dir' => true,
                'blocks' => resource_path('views/twill/blocks'),
                'repeaters' => resource_path('views/twill/repeaters'),
            ],
        ],
    ],

    'dashboard' => [
        'modules' => [
            'App\Models\Page' => [
                'name' => 'pages',
                'label' => 'Sayfalar',
                'label_singular' => 'Sayfa',
                'count' => true,
                'create' => true,
                'activity' => true,
                'draft' => true,
                'search' => true,
            ],
            'App\Models\Article' => [
                'name' => 'articles',
                'label' => 'Haberler ve duyurular',
                'label_singular' => 'Haber',
                'count' => true,
                'create' => true,
                'activity' => true,
                'draft' => true,
                'search' => true,
            ],
            'App\Models\Entry' => [
                'name' => 'entries',
                'label' => 'İçerik türü kayıtları',
                'label_singular' => 'Kayıt',
                'count' => false,
                'create' => false,
                'activity' => true,
                'draft' => false,
                'search' => true,
            ],
        ],
        'analytics' => ['enabled' => false],
        'search_endpoint' => 'twill.search',
    ],
];
