<?php

/*
 * Let's Digital kurumsal sitesini temsil eden örnek içerik. Metinler, tarihler
 * ve iletişim bilgileri kurmacadır. php artisan site:demo ile yüklenir.
 */

$p = fn (string ...$lines) => implode('', $lines);

return [
    'settings' => [
        'name' => "Let's Digital",
        'email' => 'merhaba@example.com',
        'phone' => '+90 212 000 00 00',
        'address' => "Örnek Mahallesi, Deneme Sokak No: 1\nİstanbul",
        'instagram_url' => 'https://www.instagram.com/example',
        'linkedin_url' => 'https://www.linkedin.com/company/example',
        'medias' => [
            'favicon' => ['file' => 'simge.png'],
            'share' => ['file' => 'paylasim.jpg', 'alt' => ['tr' => "Let's Digital"]],
        ],
    ],

    'pages' => [
        'home' => [
            'template' => 'home',
            'title' => ['tr' => 'Ana sayfa'],
            'slug' => ['tr' => 'ana-sayfa'],
            'seo_title' => ['tr' => "Let's Digital | Kurumsal web siteleri"],
            'seo_description' => ['tr' => 'Kurumlar için web sitesi tasarlıyor, geliştiriyor ve yayındaki sitelerin bakımını üstleniyoruz.'],
            'blocks' => [
                ['type' => 'hero', 'page' => 'contact',
                    'content' => [
                        'title' => ['tr' => 'Siteniz açıldığı gün değil, üç yıl sonra da iyi olsun.'],
                        'text' => ['tr' => 'Kurumlar için web sitesi tasarlıyor, geliştiriyor ve bakımını üstleniyoruz. Ekibiniz içeriği kendi panelinden yönetiyor.'],
                        'link_label' => ['tr' => 'Projenizi anlatın'],
                    ],
                    'medias' => ['hero_image' => ['file' => 'acilis.jpg']],
                ],
                ['type' => 'servicecards',
                    'content' => ['title' => ['tr' => 'Neler yapıyoruz?'], 'layout' => 'list'],
                    'repeaters' => ['cards' => [
                        ['page' => 'services', 'medias' => ['card_image' => ['file' => 'web-tasarim.jpg']], 'content' => [
                            'title' => ['tr' => 'Web tasarım ve geliştirme'],
                            'text' => ['tr' => 'Kurumunuzun diline uyan, telefonda da masaüstünde de rahat okunan siteler.'],
                            'link_label' => ['tr' => 'Ayrıntılar'],
                        ]],
                        ['page' => 'services', 'medias' => ['card_image' => ['file' => 'marka.jpg']], 'content' => [
                            'title' => ['tr' => 'Marka kimliği'],
                            'text' => ['tr' => 'Logo, renk ve yazı düzeni. Sitede, sunumda ve basılı işte aynı görünüm.'],
                            'link_label' => ['tr' => 'Ayrıntılar'],
                        ]],
                        ['page' => 'services', 'medias' => ['card_image' => ['file' => 'icerik.jpg']], 'content' => [
                            'title' => ['tr' => 'İçerik ve arama görünürlüğü'],
                            'text' => ['tr' => 'Ziyaretçinin sorduğu soruya yanıt veren sayfalar, arama motorlarının anlayacağı bir yapı.'],
                            'link_label' => ['tr' => 'Ayrıntılar'],
                        ]],
                        ['page' => 'services', 'medias' => ['card_image' => ['file' => 'bakim.jpg']], 'content' => [
                            'title' => ['tr' => 'Bakım ve destek'],
                            'text' => ['tr' => 'Güncellemeler önce deneme ortamında sınanır, sonra sitenize uygulanır.'],
                            'link_label' => ['tr' => 'Ayrıntılar'],
                        ]],
                    ]],
                ],
                ['type' => 'textimage',
                    'content' => [
                        'title' => ['tr' => 'İşin nerede olduğunu her hafta görürsünüz'],
                        'text' => ['tr' => $p(
                            '<p>Her proje üç aşamada ilerler: içerik haritası, tasarım ve geliştirme. Bir aşama onaylanmadan sonrakine geçmeyiz.</p>',
                            '<ul><li>Haftalık kısa ilerleme notu</li><li>Her aşamada tıklanabilir önizleme</li><li>Yayından sonra ekip eğitimi</li></ul>',
                        )],
                        'side' => 'left',
                    ],
                    'medias' => ['text_image' => ['file' => 'surec.jpg', 'alt' => ['tr' => 'Üç sütunlu iş takip panosu']]],
                ],
                ['type' => 'latestnews', 'content' => ['title' => ['tr' => 'Bizden haberler'], 'article_type' => 'all', 'count' => 3]],
                ['type' => 'calltoaction', 'page' => 'contact', 'content' => [
                    'title' => ['tr' => 'Aklınızdaki siteyi konuşalım'],
                    'text' => ['tr' => 'Kısa bir mesaj yeterli. Bir iş günü içinde yanıtlıyoruz.'],
                    'link_label' => ['tr' => 'Bize yazın'],
                ]],
            ],
        ],

        'about' => [
            'title' => ['tr' => 'Hakkımızda', 'en' => 'About us'],
            'slug' => ['tr' => 'hakkimizda', 'en' => 'about'],
            'summary' => [
                'tr' => 'Küçük bir ekibiz. Az sayıda işe aynı anda bakıyor, yaptığımız siteleri yıllarca takip ediyoruz.',
                'en' => 'We are a small team. We take on a few projects at a time and look after the sites we build for years.',
            ],
            'medias' => ['cover' => ['file' => 'studyo.jpg', 'alt' => [
                'tr' => 'Çalışma masasında taslaklar, not kâğıtları ve renk kartelası',
                'en' => 'Sketches, sticky notes and colour swatches on a desk',
            ]]],
            'blocks' => [
                ['type' => 'richtext', 'content' => ['text' => [
                    'tr' => $p(
                        '<h2>Nasıl çalışıyoruz?</h2>',
                        '<p>Önce kurumunuzu ve sitenizi kullanan kişileri tanırız. Tasarıma, hangi sayfanın ne işe yaradığı netleştikten sonra başlarız.</p>',
                        '<p>Kullandığımız araçları az ve sade tutarız. Böylece siteniz yıllar sonra da güncellenebilir, başka bir ekip devraldığında da anlaşılır kalır.</p>',
                        '<h3>Neye dikkat ederiz?</h3>',
                        '<ul><li>Herkesin okuyabildiği, erişilebilir sayfalar</li><li>Yavaş bağlantıda da açılan hafif bir yapı</li><li>İçeriğin size ait olması ve kolayca taşınabilmesi</li></ul>',
                    ),
                    'en' => $p(
                        '<h2>How we work</h2>',
                        '<p>We start by getting to know your organisation and the people who use your site. Design begins once we agree on what each page is for.</p>',
                        '<p>We keep our tools few and simple, so your site can still be updated years from now and stays clear to any team that takes it over.</p>',
                        '<h3>What we care about</h3>',
                        '<ul><li>Accessible pages that everyone can read</li><li>Light pages that open on slow connections</li><li>Content that belongs to you and is easy to move</li></ul>',
                    ),
                ]]],
                ['type' => 'calltoaction', 'page' => 'contact', 'content' => [
                    'title' => ['tr' => 'Tanışalım'],
                    'text' => ['tr' => 'Projenizi birkaç cümleyle anlatın, gerisini birlikte netleştirelim.'],
                    'link_label' => ['tr' => 'Bize yazın'],
                ]],
            ],
        ],

        'services' => [
            'title' => ['tr' => 'Hizmetler'],
            'slug' => ['tr' => 'hizmetler'],
            'summary' => ['tr' => 'Sitenizin tasarımından yayın sonrası bakımına kadar olan işleri tek ekip olarak yürütüyoruz.'],
            'blocks' => [
                ['type' => 'servicecards',
                    'content' => ['title' => ['tr' => ''], 'layout' => 'grid'],
                    'repeaters' => ['cards' => [
                        ['medias' => ['card_image' => ['file' => 'web-tasarim.jpg']], 'content' => [
                            'title' => ['tr' => 'Web tasarım ve geliştirme'],
                            'text' => ['tr' => 'Sayfa planı, arayüz tasarımı ve geliştirme. Ekibinizin kullanacağı yönetim paneli dahildir.'],
                        ]],
                        ['medias' => ['card_image' => ['file' => 'marka.jpg']], 'content' => [
                            'title' => ['tr' => 'Marka kimliği'],
                            'text' => ['tr' => 'Logo, renk paleti, yazı tipi seçimi ve bunların nasıl kullanılacağını anlatan kısa bir kılavuz.'],
                        ]],
                        ['medias' => ['card_image' => ['file' => 'icerik.jpg']], 'content' => [
                            'title' => ['tr' => 'İçerik ve arama görünürlüğü'],
                            'text' => ['tr' => 'Var olan içeriğin gözden geçirilmesi, yeni metinler ve eski adreslerin kaybolmadan taşınması.'],
                        ]],
                        ['medias' => ['card_image' => ['file' => 'bakim.jpg']], 'content' => [
                            'title' => ['tr' => 'Bakım ve destek'],
                            'text' => ['tr' => 'Düzenli yedek, güvenlik güncellemeleri ve ekibinizin sorularına yanıt.'],
                        ]],
                    ]],
                ],
                ['type' => 'textimage',
                    'content' => [
                        'title' => ['tr' => 'WordPress sitenizi taşıyoruz'],
                        'text' => ['tr' => '<p>Eski sitenizdeki yazıları, görselleri ve adresleri yeni yapıya aktarıyoruz. Arama motorlarındaki eski bağlantılar yeni sayfaya tek adımda yönlenir.</p>'],
                        'side' => 'right',
                    ],
                    'medias' => ['text_image' => ['file' => 'surec.jpg', 'alt' => ['tr' => 'Üç sütunlu iş takip panosu']]],
                ],
                ['type' => 'calltoaction', 'page' => 'contact', 'content' => [
                    'title' => ['tr' => 'Hangi hizmete ihtiyacınız olduğundan emin değil misiniz?'],
                    'text' => ['tr' => 'Sitenizin adresini gönderin, birlikte bakalım.'],
                    'link_label' => ['tr' => 'Bize yazın'],
                ]],
            ],
        ],

        'news' => [
            'template' => 'news',
            'title' => ['tr' => 'Haberler'],
            'slug' => ['tr' => 'haberler'],
            'summary' => ['tr' => 'Tamamladığımız işler, duyurular ve çalışırken öğrendiklerimiz.'],
        ],

        'contact' => [
            'template' => 'contact',
            'title' => ['tr' => 'İletişim'],
            'slug' => ['tr' => 'iletisim'],
            'summary' => ['tr' => 'Projenizi, sorunuzu veya eski sitenizin adresini yazın. Bir iş günü içinde yanıtlıyoruz.'],
        ],
    ],

    'articles' => [
        'accessibility' => [
            'type' => 'news',
            'publish_start_date' => '2026-11-18 10:00:00',
            'title' => ['tr' => 'Erişilebilir renkler için küçük bir rehber'],
            'slug' => ['tr' => 'erisilebilir-renkler'],
            'summary' => ['tr' => 'Metin ile zemin arasındaki kontrastı nasıl ölçüyor, markanın renklerini nasıl koruyoruz?'],
            'medias' => ['cover' => ['file' => 'haber-erisilebilirlik.jpg', 'alt' => ['tr' => 'Farklı kontrasttaki iki yazı örneği']]],
            'blocks' => [
                ['type' => 'richtext', 'content' => ['text' => ['tr' => $p(
                    '<p>Bir sayfadaki metni herkesin okuyabilmesi, yazı ile zemin arasındaki kontrasta bağlıdır. Gövde metni için en az 4,5’e 1 oranını hedefliyoruz.</p>',
                    '<h2>Önce ölçüyoruz</h2><p>Markanın renklerini yan yana koyup her çiftin oranını hesaplıyoruz. Yetersiz kalan çiftleri metinde değil, geniş yüzeylerde kullanıyoruz.</p>',
                    '<h2>Rengi tek başına kullanmıyoruz</h2><p>Hata, uyarı veya seçili durum yalnızca renkle anlatılmaz. Yanında mutlaka bir metin ya da biçim farkı olur.</p>',
                )]]],
            ],
        ],
        'speed' => [
            'type' => 'news',
            'publish_start_date' => '2026-10-06 10:00:00',
            'title' => ['tr' => 'Yavaş sayfanın nedeni çoğu zaman görseldir'],
            'slug' => ['tr' => 'yavas-sayfanin-nedeni'],
            'summary' => ['tr' => 'Büyük görselleri ekrana göre küçültmek, bir sayfayı hızlandırmanın en kolay yolu.'],
            'medias' => ['cover' => ['file' => 'haber-hiz.jpg', 'alt' => ['tr' => 'İbresi sağa yaslanmış hız göstergesi']]],
            'blocks' => [
                ['type' => 'richtext', 'content' => ['text' => ['tr' => $p(
                    '<p>Telefon ekranında 400 piksel genişliğinde görünen bir fotoğrafı 4000 piksel olarak göndermek, ziyaretçiyi boşuna bekletir.</p>',
                    '<p>Sitelerimizde görseller yüklendikten sonra farklı boyutlarda hazırlanır. Tarayıcı kendi ekranına uygun olanı indirir.</p>',
                )]]],
            ],
        ],
        'office' => [
            'type' => 'announcement',
            'publish_start_date' => '2026-09-01 10:00:00',
            'title' => ['tr' => 'Çalışma saatlerimiz değişti'],
            'slug' => ['tr' => 'calisma-saatlerimiz'],
            'summary' => ['tr' => 'Hafta içi 09.00 ile 18.00 arasında bize ulaşabilirsiniz.'],
            'medias' => ['cover' => ['file' => 'haber-ofis.jpg', 'alt' => ['tr' => 'Üzerinde ekran, bitki ve kupa bulunan masa']]],
            'blocks' => [
                ['type' => 'richtext', 'content' => ['text' => ['tr' => '<p>Eylül ayından itibaren hafta içi 09.00 ile 18.00 arasında çalışıyoruz. Acil destek kapsamındaki siteler için hafta sonu nöbeti aynı biçimde sürüyor.</p>']]],
            ],
        ],
    ],

    'menus' => [
        'header' => [['page' => 'about'], ['page' => 'services'], ['page' => 'news'], ['page' => 'contact']],
        'footer' => [
            ['page' => 'about'],
            ['page' => 'services'],
            ['page' => 'contact'],
            ['label' => ['tr' => 'Erişilebilirlik ilkeleri (W3C)'], 'url' => 'https://www.w3.org/WAI/standards-guidelines/wcag/'],
        ],
    ],

    // Eski WordPress adreslerini temsil eder: /kurumsal/biz-kimiz -> /hakkimizda
    'redirects' => [
        '/kurumsal/biz-kimiz' => '/hakkimizda',
        '/blog' => '/haberler',
    ],
];
