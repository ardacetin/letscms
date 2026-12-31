<?php

/*
 * İkinci deneme sitesi. Kuzey Atölye gerçek bir kurum değildir; aynı koddan
 * iki bağımsız sitenin çalıştığını göstermek için vardır.
 */
return [
    'settings' => [
        'name' => 'Kuzey Atölye',
        'email' => 'atolye@example.org',
        'phone' => '+90 362 000 00 00',
        'address' => "Deneme Sanayi Sitesi, 4. Blok No: 12\nSamsun",
        'instagram_url' => 'https://www.instagram.com/example',
        'medias' => [
            'favicon' => ['file' => 'simge.png'],
            'share' => ['file' => 'tezgah.jpg'],
        ],
    ],

    'pages' => [
        'home' => [
            'template' => 'home',
            'title' => ['tr' => 'Ana sayfa'],
            'slug' => ['tr' => 'ana-sayfa'],
            'seo_title' => ['tr' => 'Kuzey Atölye | Ölçüye göre ahşap işler'],
            'seo_description' => ['tr' => 'Ölçüye göre masif masa, kitaplık ve merdiven yapan marangoz atölyesi.'],
            'blocks' => [
                ['type' => 'hero', 'page' => 'contact',
                    'content' => [
                        'title' => ['tr' => 'Çivi yerine geçme kullanıyoruz'],
                        'text' => ['tr' => 'Masif ağaçtan masa, kitaplık ve merdiven yapıyoruz. Her iş mekânınızın ölçüsüne göre çizilir.'],
                        'link_label' => ['tr' => 'Ölçü randevusu isteyin'],
                    ],
                    'medias' => ['hero_image' => ['file' => 'acilis.jpg', 'alt' => ['tr' => 'Kırlangıç kuyruğu geçmeyle birleşen iki ahşap parça']]],
                ],
                ['type' => 'servicecards',
                    'content' => ['title' => ['tr' => 'Atölyeden çıkan işler'], 'layout' => 'grid'],
                    'repeaters' => ['cards' => [
                        ['medias' => ['card_image' => ['file' => 'masa.jpg']], 'content' => ['title' => ['tr' => 'Masa'], 'text' => ['tr' => 'Dişbudak ve meşe. Yağ veya vernikle korunur.']]],
                        ['medias' => ['card_image' => ['file' => 'kitaplik.jpg']], 'content' => ['title' => ['tr' => 'Kitaplık'], 'text' => ['tr' => 'Duvardan duvara, raf aralığı kitaplarınıza göre.']]],
                        ['medias' => ['card_image' => ['file' => 'merdiven.jpg']], 'content' => ['title' => ['tr' => 'Merdiven'], 'text' => ['tr' => 'Basamak kaplama ve metal korkulukla birlikte.']]],
                    ]],
                ],
                ['type' => 'latestnews', 'content' => ['title' => ['tr' => 'Tezgâhtan notlar'], 'article_type' => 'news', 'count' => 3]],
                ['type' => 'calltoaction', 'page' => 'contact', 'content' => [
                    'title' => ['tr' => 'Ölçüyü biz alalım'],
                    'text' => ['tr' => 'Samsun içinde keşif ücretsizdir.'],
                    'link_label' => ['tr' => 'Bize yazın'],
                ]],
            ],
        ],
        'about' => [
            'title' => ['tr' => 'Atölye'],
            'slug' => ['tr' => 'atolye'],
            'summary' => ['tr' => 'Dört usta, bir çırak ve otuz yıllık bir planya.'],
            'medias' => ['cover' => ['file' => 'tezgah.jpg', 'alt' => ['tr' => 'Tezgâh üstünde rende, cetvel ve talaşlar']]],
            'blocks' => [
                ['type' => 'richtext', 'content' => ['text' => ['tr' => '<h2>Ağacı biz seçiyoruz</h2><p>Keresteyi doğrudan kesimhaneden alıyor, atölyede en az bir yıl dinlendiriyoruz. Böylece mobilya evinizde çalışmaz, çatlamaz.</p>']]],
            ],
        ],
        'news' => [
            'template' => 'news',
            'title' => ['tr' => 'Notlar'],
            'slug' => ['tr' => 'notlar'],
        ],
        'contact' => [
            'template' => 'contact',
            'title' => ['tr' => 'İletişim'],
            'slug' => ['tr' => 'iletisim'],
            'summary' => ['tr' => 'Yaptırmak istediğiniz işi ve yaklaşık ölçülerini yazın.'],
        ],
    ],

    'articles' => [
        'timber' => [
            'type' => 'news',
            'publish_start_date' => '2026-11-02 07:00:00',
            'title' => ['tr' => 'Kereste neden dinlendirilir?'],
            'slug' => ['tr' => 'kereste-neden-dinlendirilir'],
            'summary' => ['tr' => 'Yeni kesilen ağaç su kaybettikçe küçülür. Beklemezsek mobilya çatlar.'],
            'medias' => ['cover' => ['file' => 'haber-kereste.jpg', 'alt' => ['tr' => 'Üst üste istiflenmiş kereste kesitleri']]],
            'blocks' => [
                ['type' => 'richtext', 'content' => ['text' => ['tr' => '<p>Yeni kesilmiş ağacın içinde çok su bulunur. Su kaybettikçe ağaç küçülür ve döner. Atölyede dinlendirilen kereste bu hareketi mobilyaya dönüşmeden tamamlar.</p>']]],
            ],
        ],
    ],

    'menus' => [
        'header' => [['page' => 'about'], ['page' => 'news'], ['page' => 'contact']],
        'footer' => [['page' => 'contact']],
    ],

    'redirects' => ['/hakkimizda' => '/atolye'],
];
