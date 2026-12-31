<?php

use App\Support\SiteTime;

/*
 * Kataloğun örnek içeriği: kurmaca bir liman kenti. site:demo ile aynı biçimdedir;
 * bu yüzden aynı içerik gerçek bir siteye yüklenip önizlemeyle karşılaştırılabilir.
 *
 * "heroes" her açılış görünümünün kendi içeriğidir. Görseller KAYNAKLAR.md içindedir.
 */

$tr = fn (string $text) => ['tr' => $text];
$image = fn (string $file, string $alt) => ['file' => $file.'.webp', 'alt' => ['tr' => $alt]];

$images = [
    'crane' => $image('tersane-vinci', 'Gün batımında suyun üzerinde duran turuncu liman vinci'),
    'boats' => $image('ahsap-tekneler', 'Limana bağlı ahşap yelkenli'),
    'canal' => $image('kanal', 'Kanal boyunca sıralanan eski evler ve bağlı kayıklar'),
    'dinghy' => $image('kirmizi-kayik', 'Turkuaz suyun ortasında tek başına bir kayık'),
    'pier' => $image('iskele-halatlari', 'Denize uzanan halat korkuluklu ahşap iskele'),
    'piles' => $image('iskele-alti', 'İskele ayaklarının arasından geçen dalgalar'),
    'gulls' => $image('martilar', 'Kıyıda uçuşan martılar'),
    'coast' => $image('kiyi-havadan', 'Kıyı şeridinin havadan görünüşü'),
    'swimmer' => $image('yuzucu', 'Açık suda kulaç atan yüzücü'),
    'lighthouse' => $image('fener', 'Gece gökyüzünün altında ışığı yanan deniz feneri'),
    'dock' => $image('havuz-merdiveni', 'İskelenin ucunda suya inen merdiven'),
    'beach' => $image('plaj-havadan', 'Kumsala vuran dalgaların havadan görünüşü'),
    'bridge' => $image('kopru-alti', 'Köprünün alttan görünüşü'),
    'wake' => $image('vapur-izi', 'Vapurun arkasında bıraktığı köpük izi ve karşı kıyı'),
    'pebbles' => $image('cakil', 'Çakıl plaj ve dalgalar'),
    'canoe' => $image('kano', 'Sisin içinde ilerleyen kano'),
    'sail' => $image('yelken', 'Yelkenlinin pruvası'),
];

$fact = fn (string $value, string $label) => ['content' => ['value' => $tr($value), 'label' => $tr($label)]];
$slide = fn (string $picture, string $title, string $text, string $page) => [
    'page' => $page, 'medias' => ['slide_image' => $images[$picture]],
    'content' => ['title' => $tr($title), 'text' => $tr($text), 'link_label' => $tr('Projeyi inceleyin')],
];
$shortcut = fn (string $label, string $page) => ['page' => $page, 'content' => ['link_label' => $tr($label)]];

$hero = fn (string $title, string $text, ?string $link = null, ?string $page = null, array $medias = [], array $content = [], array $repeaters = []) => array_filter([
    'type' => 'hero',
    'page' => $page,
    'content' => ['title' => $tr($title), 'text' => $tr($text)] + ($link ? ['link_label' => $tr($link)] : []) + $content,
    'medias' => $medias,
    'repeaters' => $repeaters,
]);

$article = fn (int $daysAgo, string $category, ?string $picture, string $slug, string $title, string $summary, string $author, string $role, ?string $portrait = null, string $type = 'news') => [
    'type' => $type,
    'publish_start_date' => now()->subDays($daysAgo)->setTime(9, 30)->toDateTimeString(),
    'category' => $category,
    'title' => $tr($title),
    'slug' => $tr($slug),
    'summary' => $tr($summary),
    'author_name' => $author,
    'author_title' => $tr($role),
    'medias' => array_filter([
        'cover' => $picture ? $images[$picture] : null,
        'author' => $portrait ? $image($portrait, $author) : null,
    ]),
    'blocks' => [['type' => 'richtext', 'content' => ['text' => $tr('<p>'.$summary.'</p>')]]],
];

$page = fn (string $title, string $slug) => ['title' => $tr($title), 'slug' => $tr($slug)];
$event = SiteTime::now()->addDays(40)->setTime(20, 30);

return [
    'images' => $images,

    'settings' => [
        'email' => 'merhaba@example.com',
        'phone' => '+90 212 000 00 00',
        'address' => "Eski Tersane, 2 numaralı hangar\nRıhtım Caddesi No: 14",
        'map_url' => 'https://maps.example.com/eski-tersane',
        'instagram_url' => 'https://www.instagram.com/example',
        'linkedin_url' => 'https://www.linkedin.com/company/example',
        'youtube_url' => 'https://www.youtube.com/@example',
        'hours' => $tr("Pazartesi: Kapalı\nSalı - Cuma: 09.00 - 18.00\nCumartesi: 10.00 - 20.00\nPazar: 11.00 - 17.00"),
        'imprint' => $tr("Yayın yönetmeni: Selin Arıkan\nYazı işleri müdürü: Halil Tan\nHaber merkezi: Umut Şenol\nFotoğraf editörü: Derya Güney\nDüzelti: İlknur Baş\nHukuk danışmanı: Av. Ozan Yücel"),
        'donation_text' => $tr('Bağışlar tekne okulunun malzeme ve burs giderlerine ayrılır. Yıllık harcama dökümü sitede yayımlanır.'),
        'newsletter_text' => $tr('Her cuma sabahı kıyıdan üç haber ve hafta sonunun etkinlik listesi. İstediğiniz an tek tıkla ayrılırsınız.'),
    ],

    'pages' => [
        'home' => ['template' => 'home'] + $page('Ana sayfa', 'ana-sayfa'),
        'news' => ['template' => 'news'] + $page('Haberler', 'haberler'),
        'city' => $page('Kent', 'kent'),
        'shipyard' => $page('Eski Tersane', 'eski-tersane'),
        'coastline' => $page('Kıyı yolu', 'kiyi-yolu'),
        'ferries' => $page('Vapur seferleri', 'vapur-seferleri'),
        'permits' => $page('İzin ve başvurular', 'izin-ve-basvurular'),
        'culture' => $page('Kültür', 'kultur'),
        'museum' => $page('Fener müzesi', 'fener-muzesi'),
        'calendar' => $page('Etkinlik takvimi', 'etkinlik-takvimi'),
        'school' => $page('Ahşap tekne okulu', 'ahsap-tekne-okulu'),
        'projects' => $page('Projeler', 'projeler'),
        'contact' => ['template' => 'contact'] + $page('İletişim', 'iletisim'),
        'press' => $page('Basın odası', 'basin-odasi'),
        'careers' => $page('Kariyer', 'kariyer'),
        'accessibility' => $page('Erişilebilirlik', 'erisilebilirlik'),
        'privacy' => $page('Kişisel veriler', 'kisisel-veriler'),
        'cookies' => $page('Çerezler', 'cerezler'),
    ],

    'menus' => [
        'header' => [
            ['page' => 'city', 'description' => $tr('Meydanlar, ulaşım ve başvurular. Kıyıda gündelik hayat için gerekenler.')],
            ['page' => 'shipyard', 'child' => true, 'description' => $tr('Meydan, atölyeler ve ziyaret saatleri')],
            ['page' => 'coastline', 'child' => true, 'description' => $tr('Dokuz kilometrelik yürüyüş rotası')],
            ['page' => 'ferries', 'child' => true, 'description' => $tr('Tarifeler ve iskeleler')],
            ['page' => 'permits', 'child' => true, 'description' => $tr('Barınak, sergi ve çekim izinleri')],
            ['page' => 'culture', 'description' => $tr('Müze, okul ve yıl boyu süren etkinlikler.')],
            ['page' => 'museum', 'child' => true, 'description' => $tr('1891’den bugüne Fener Burnu')],
            ['page' => 'calendar', 'child' => true, 'description' => $tr('Bu ay kıyıda neler var?')],
            ['page' => 'school', 'child' => true, 'description' => $tr('Altı aylık yapım programı')],
            ['page' => 'projects'],
            ['page' => 'news'],
            ['page' => 'contact'],
        ],
        'utility' => [['page' => 'press'], ['page' => 'careers'], ['page' => 'accessibility']],
        'footer' => [['page' => 'press'], ['page' => 'privacy'], ['page' => 'cookies'], ['page' => 'accessibility']],
    ],

    // "Uzun menü" durumunda üst menüye eklenen başlıklar.
    'long_menu' => ['Belediye meclisi ve kararlar', 'Gençlik ve spor merkezleri', 'Sıkça sorulan sorular', 'Gönüllü olun'],

    'heroes' => [
        'hero-text' => $hero('Rıhtımdaki otopark kalktı, yerine meydan geldi', 'Eski Tersane kırk yıl sonra yeniden yürüyerek geçilebiliyor. Projenin çizimlerini, bütçesini ve takvimini bu sayfada topladık.', 'Projeyi inceleyin', 'shipyard'),
        'hero-centered' => $hero('Körfezin iki yakası yaz boyunca vapurla bağlanıyor', 'Kuzey ve güney iskeleleri arasında her gün on iki sefer var. İlk vapur 06.40’ta kalkıyor.', 'Sefer saatleri', 'ferries', ['hero_gallery' => [$images['lighthouse'], $images['wake']]]),
        'hero-fullbleed' => $hero('Tersane kente açıldı', 'Vinçler yerinde kaldı, çit kalktı. Alan her gün 08.00 ile 22.00 arasında gezilebiliyor.', 'Ziyaret bilgileri', 'shipyard', ['hero_image' => $images['crane']]),
        'hero-split' => $hero('Ahşap tekne okulu yeni dönem kayıtlarını açtı', 'On iki kişilik sınıf mart ayında başlıyor. Program altı ay sürüyor ve öğrencilerin yaptığı kayığın suya inmesiyle bitiyor.', 'Programı görün', 'school', ['hero_image' => $images['boats']]),
        'hero-cover' => $hero('Suyun altındaki mahalle', 'İskele ayaklarına tutunarak yaşayan kırk iki türü bir yıl boyunca izledik.', 'Dosyayı okuyun', 'news', ['hero_image' => $images['piles']]),
        'hero-overlap' => $hero('Fener Burnu yeniden ışık veriyor', '1891 yapımı deniz feneri iki yıllık onarımdan çıktı. Kule nisandan itibaren hafta sonları gezilebilecek.', 'Onarımın hikâyesi', 'museum', ['hero_image' => $images['lighthouse']]),
        'hero-headlines' => $hero('Kıyıda bu hafta', 'Kent, deniz ve kültürden seçtiklerimiz'),
        'hero-mosaic' => $hero('Bir yıl boyunca aynı kıyıyı çektiler', 'Beş fotoğrafçının dokuz kilometrelik kıyı şeridinde ürettiği 3.400 karelik arşiv herkese açık.', 'Arşivi gezin', 'projects', ['hero_gallery' => [$images['bridge'], $images['dinghy'], $images['pier'], $images['pebbles'], $images['canoe']]]),
        'hero-campaign' => $hero('Son ahşap balıkçı teknesini birlikte yüzdürelim', '“Güler Hanım” 1962’de bu kıyıda yapıldı. Omurgasının yenilenmesi için mayıs sonuna kadar 750 bin lira gerekiyor.', 'Kampanyaya katılın', 'school', ['hero_image' => $images['sail']], ['campaign_raised' => 412500, 'campaign_goal' => 750000]),
        'hero-stats' => $hero('Kıyı yolu açıldıktan sonra ne değişti?', 'İlk yılın sayımları belediyenin ve üniversitenin ortak ölçümlerine dayanıyor. Ham veriler indirilebilir.', 'Raporun tamamı', 'coastline', [], [], ['facts' => [
            $fact('9 km', 'kesintisiz yürüyüş yolu'), $fact('%38', 'azalan araç trafiği'), $fact('640', 'dikilen ağaç'), $fact('12', 'günlük vapur seferi'),
        ]]),
        'hero-project' => $hero('Açık hava havuzu', 'Deniz suyuyla dolan elli metrelik havuz, eski kömür iskelesinin üzerine kuruldu. Basamaklar gelgite göre açılıp kapanıyor.', 'Çizimler ve fotoğraflar', 'projects', ['hero_image' => $images['dock'], 'hero_gallery' => [$images['swimmer'], $images['pebbles']]], [], ['facts' => [
            $fact('Güney rıhtımı', 'Yer'), $fact('2.150 m²', 'Alan'), $fact('2026', 'Tamamlanma'), $fact('Körfez Belediyesi', 'İşveren'),
        ]]),
        'hero-event' => $hero('Açık havada deniz filmleri', 'Beş akşam, beş film ve rıhtıma kurulan dev perde. Gösterimler ücretsiz; yağmurda hangara geçiyoruz.', 'Yer ayırtın', 'calendar', ['hero_image' => $images['wake']], [
            'event_start' => $event->toIso8601String(), 'event_end' => $event->copy()->addHours(2)->toIso8601String(), 'event_place' => $tr('Eski Tersane, kuzey rıhtımı'),
        ]),
        'hero-search' => $hero('Kıyıyla ilgili işinizi buradan bulun', 'Sefer saatleri, izinler, etkinlikler ve duyurular tek aramada.', null, null, [], [], ['links' => [
            $shortcut('Vapur seferleri', 'ferries'), $shortcut('Barınak başvurusu', 'permits'), $shortcut('Etkinlik takvimi', 'calendar'), $shortcut('Tekne okuluna kayıt', 'school'),
        ]]),
        'hero-slides' => $hero('Kıyıda tamamlanan dört iş', 'Her biri yürüyerek gezilebilir.', null, null, [], [], ['slides' => [
            $slide('pier', 'Halatlı iskele', 'Fırtınada yıkılan iskele, sökülen gemi kerestesiyle yeniden kuruldu.', 'projects'),
            $slide('dock', 'Açık hava havuzu', 'Deniz suyuyla dolan elli metrelik havuz yıl boyunca açık.', 'projects'),
            $slide('bridge', 'Köprü altı parkı', 'Otoyolun altındaki boşluk gölgeli bir spor alanına dönüştü.', 'projects'),
            $slide('lighthouse', 'Fener Burnu onarımı', '1891 yapımı kulenin taşları tek tek numaralanarak sağlamlaştırıldı.', 'museum'),
        ]]),
        'hero-panorama' => $hero('Kıyı yolu ilk kez baştan sona yürünebiliyor', 'Dokuz kilometrelik rotanın son parçası da açıldı. Yolun tamamı bebek arabası ve tekerlekli sandalyeye uygun.', 'Rotayı görün', 'coastline', ['hero_image' => $images['coast']]),
    ],

    // Açılış ve haberlerden sonra gelen ortak bloklar.
    'blocks' => [
        'textimage' => ['type' => 'textimage', 'content' => [
            'title' => $tr('Meydanı kullananlar çizdi'),
            'text' => $tr('<p>Tasarıma başlamadan önce balıkçılar, öğrenciler ve mahalle sakinleriyle on bir toplantı yaptık. Bankların yeri ve gölgelik, o notlardan çıktı.</p><ul><li>214 kişi görüş verdi</li><li>Çizimler üç kez değişti</li><li>Bütün tutanaklar yayımlandı</li></ul>'),
            'side' => 'right',
        ], 'medias' => ['text_image' => $images['gulls']]],
        'calltoaction' => ['type' => 'calltoaction', 'page' => 'contact', 'content' => [
            'title' => $tr('Kıyı için bir fikriniz mi var?'),
            'text' => $tr('Birkaç cümle yeterli. Her öneriyi okuyor, iki hafta içinde yanıtlıyoruz.'),
            'link_label' => $tr('Bize yazın'),
        ]],
        'servicecards' => ['type' => 'servicecards', 'content' => ['title' => $tr('Kıyıda yapabilecekleriniz'), 'layout' => 'grid'], 'repeaters' => ['cards' => [
            ['page' => 'ferries', 'medias' => ['card_image' => $images['wake']], 'content' => ['title' => $tr('Karşıya geçin'), 'text' => $tr('Günde on iki sefer, yolculuk yirmi iki dakika.'), 'link_label' => $tr('Sefer saatleri')]],
            ['page' => 'school', 'medias' => ['card_image' => $images['boats']], 'content' => ['title' => $tr('Tekne yapmayı öğrenin'), 'text' => $tr('Usta çırak düzeninde altı aylık program.'), 'link_label' => $tr('Program')]],
            ['page' => 'coastline', 'medias' => ['card_image' => $images['beach']], 'content' => ['title' => $tr('Kıyıyı yürüyün'), 'text' => $tr('Dokuz kilometre, dört mola noktası, iki plaj.'), 'link_label' => $tr('Rota')]],
        ]]],
        'richtext' => ['type' => 'richtext', 'content' => ['text' => $tr('<h2>Ziyaretinizden önce</h2><p>Eski Tersane’nin içinde araç kullanılmaz. En yakın vapur iskelesi kuzey kapısına üç dakika, otobüs durağı güney kapısına beş dakika yürüme mesafesindedir.</p><h3>Yanınızda bulunsun</h3><ul><li>Rüzgâra karşı ince bir ceket</li><li>Suya girecekseniz kaymayan ayakkabı</li></ul><p>Tekerlekli sandalye ve bebek arabası için <a href="https://example.com">erişim haritasına</a> bakın.</p>')]],
    ],

    'articles' => [
        $article(1, 'kent', 'crane', 'tersanenin-citi-kalkti', 'Tersanenin çiti kalktı, ilk hafta sonu 40 bin kişi geldi', 'Yetkililer beklenenin iki katı ziyaretçi ağırladıklarını söylüyor. Hafta sonu vapur seferleri artırılacak.', 'Umut Şenol', 'Kent muhabiri'),
        $article(2, 'deniz', 'dinghy', 'korfez-suyu-berraklasti', 'Körfez suyu on yılın en berrak düzeyinde', 'Üniversitenin ölçümlerine göre görüş derinliği yedi metreye çıktı. Uzmanlar artışı arıtma tesisine bağlıyor.', 'Derya Güney', 'Deniz ve çevre editörü', 'yazar-1'),
        $article(3, 'gorus', 'beach', 'kiyi-kimin', 'Kıyı kimin? Şezlongdan önce konuşmamız gerekenler', 'Yasada kıyı herkesin. Uygulamada ise havlu serecek yer bulmak için sabah yedide yola çıkmak gerekiyor.', 'Nermin Aksoy', 'Kent plancısı', 'yazar-3'),
        $article(5, 'kultur', 'lighthouse', 'fener-burnu-muze-oluyor', 'Fener Burnu feneri müze oluyor', 'Kulenin ilk katında fenercilerin günlükleri sergilenecek. Açılış nisanın ikinci haftasında.', 'Halil Tan', 'Kültür sanat yazarı', 'yazar-2'),
        $article(6, 'spor', 'swimmer', 'acik-deniz-yarisi', 'Açık deniz yüzme yarışına 1.200 başvuru', 'Üç kilometrelik parkur bu yıl ilk kez köprünün altından geçecek. Kura çekimi cuma günü.', 'Ece Duman', 'Spor muhabiri'),
        $article(8, 'ekonomi', 'pier', 'balik-hali-tasiniyor', 'Balık hali yeni iskeleye taşınıyor', 'Sabah mezatı haziranda yeni yerinde başlayacak. Balıkçılar soğuk hava deposunun bu tarihe yetişmesini istiyor.', 'Umut Şenol', 'Kent muhabiri'),
        $article(9, 'deniz', null, 'kuzey-iskelesi-bakimda', 'Kuzey iskelesi 12-14 Nisan’da bakıma alınıyor', 'Seferler üç gün boyunca güney iskelesinden yapılacak. Ek otobüs hattı 06.00’da başlıyor.', 'İşletme müdürlüğü', 'Vapur işletmesi', null, 'announcement'),
        $article(11, 'kultur', 'canal', 'depolar-atolyeye-donusuyor', 'Kanal boyundaki depolar sanatçı atölyesine dönüşüyor', 'On dört atölye için başvurular açıldı. Kira ilk yıl alınmayacak.', 'Halil Tan', 'Kültür sanat yazarı', 'yazar-2'),
        $article(13, 'spor', 'canoe', 'kano-parkuru', 'Sabah sisinde kano: yeni parkur dört kilometre', 'Kulüp, yeni başlayanlar için her pazar rehberli tur düzenliyor.', 'Ece Duman', 'Spor muhabiri'),
    ],
];
