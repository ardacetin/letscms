<?php

/*
 * Tasarım kütüphanesinin tek kayıt listesi. Katalog, panel ve ön yüz bu listeyi okur.
 *
 * Kimlikler kalıcıdır: kullanımdaki bir kimliği silmeyin ve anlamını değiştirmeyin.
 * Yayındaki sitelerin görünüşünü değiştirecek bir yenilik yeni bir kimlikle eklenir.
 *
 *   fields   Görünümün kullandığı alanlar. Panel, alanı yalnızca bu görünümlerde açar.
 *   required Dolu olmadığında görünümün kendi karakterini gösteremediği alanlar.
 *   empty    Bu alanlar boşken ziyaretçinin gördüğü.
 *   content  Beslendiği içerik türü.
 *   overlay  Açılış, üzerine saydam üst menü binebilecek koyu bir görselle başlar.
 *   aside    Üst menü geniş ekranda sol sütundur; sayfa sağa kayar.
 */

$design = fn (string $family, string $name, string $description, array $fields, array $required, string $empty, string $content, array $extra = []) => [
    'family' => $family, 'name' => $name, 'description' => $description, 'fields' => $fields,
    'required' => $required, 'empty' => $empty, 'content' => $content, 'overlay' => false, 'aside' => false, ...$extra,
];

$header = fn (string $view, ...$rest) => ['view' => "components.designs.header.$view", ...$design('header', ...$rest)];
$footer = fn (string $view, ...$rest) => ['view' => "components.designs.footer.$view", ...$design('footer', ...$rest)];
$hero = fn (string $view, ...$rest) => ['view' => "components.designs.hero.$view", ...$design('hero', ...$rest)];
$card = fn (string $view, ...$rest) => ['view' => "components.designs.card.$view", ...$design('card', ...$rest)];

return [
    'defaults' => [
        'header' => 'header-inline',
        'footer' => 'footer-contact',
        'hero' => 'hero-split',
        'card' => 'card-stacked',
    ],

    'items' => [
        // Üst menü (10)
        'header-inline' => $header('inline', 'Sol logolu yatay', 'Logo solda, menü ve dil seçimi sağda. Kısa menülü kurumsal siteler için.',
            ['menu'], ['menu'], 'Menü boşsa yalnızca logo ve dil seçimi kalır.', 'Üst menü'),
        'header-split' => $header('split', 'Ortalanmış logonun iki yanında menü', 'Logo ortada durur, bağlantılar iki yana eşit dağılır.',
            ['menu'], ['menu'], 'Tek bağlantı varsa solda görünür, logo ortada kalır.', 'Üst menü'),
        'header-utility' => $header('utility', 'Yardımcı linkli çift sıra', 'Üst sırada yardımcı bağlantılar ve telefon, alt sırada büyük ana menü.',
            ['menu', 'utility', 'phone'], ['menu', 'utility'], 'Yardımcı menü, telefon ve dil yoksa üst sıra hiç açılmaz.', 'Üst menü ve yardımcı menü'),
        'header-mega' => $header('mega', 'Geniş açılır mega menü', 'Alt bağlantısı olan menü, açıklamalı ve son haberli geniş bir panel açar.',
            ['menu', 'menu_children', 'articles'], ['menu', 'menu_children'], 'Alt bağlantısı olmayan menü düz bağlantı kalır. Haber yoksa panel tam genişliği kullanır.', 'Üst menü, alt bağlantılar ve son haber'),
        'header-search' => $header('search', 'Arama odaklı yayın menüsü', 'Büyük arama alanı üst sıranın merkezinde, bölümler altında tek satırda.',
            ['menu', 'search', 'tagline'], ['menu', 'search'], 'Arama hizmeti bağlı değilse alanın yerinde kısa tanıtım görünür.', 'Üst menü ve arama hizmeti'),
        'header-donation' => $header('donation', 'Bağış düğmeli vakıf menüsü', 'Kısa tanıtım logonun yanında, bağış düğmesi sağ kenarda tam yükseklikte.',
            ['menu', 'tagline', 'donation'], ['menu', 'donation'], 'Bağış adresi bağlı değilse düğme görünmez, menü sağ kenara yaslanır.', 'Üst menü ve bağış adresi'),
        'header-overlay' => $header('overlay', 'Tam ekran açılır menü', 'Yalnızca logo ve menü düğmesi. Menü bütün ekranı kaplayan dev puntolu bir sayfadır.',
            ['menu', 'phone', 'email', 'social'], ['menu'], 'İletişim ve sosyal medya boşsa yalnızca menü görünür.', 'Üst menü ve iletişim bilgileri'),
        'header-rail' => $header('rail', 'Dikey kenar menüsü', 'Geniş ekranda menü sol kenarda sabit bir sütundur; dar ekranda üst çubuğa döner.',
            ['menu', 'tagline', 'phone', 'email'], ['menu'], 'Tanıtım ve iletişim boşsa sütunun altı boş kalır.', 'Üst menü ve iletişim bilgileri', ['aside' => true]),
        'header-transparent' => $header('transparent', 'Görsel üzerinde şeffaf menü', 'Menü, sayfayı açan görselin üzerine biner.',
            ['menu'], ['menu'], 'Sayfa görselli bir açılışla başlamıyorsa menü kendi zemini üzerinde durur.', 'Üst menü ve görselli açılış'),
        'header-newspaper' => $header('newspaper', 'Kategori şeritli gazete başlığı', 'Gün ve tarih, büyük yayın adı ve her biri kendi renginde kategori şeridi.',
            ['menu', 'categories', 'tagline'], ['categories'], 'Kategori tanımlı değilse şeritte ana menü yer alır.', 'Haber kategorileri ve üst menü'),

        // Alt bilgi (8)
        'footer-line' => $footer('line', 'Tek satır', 'Ad, bağlantılar ve sosyal medya aynı satırda.',
            ['footer_menu', 'social'], [], 'Boş bölümler atlanır; site adı her zaman kalır.', 'Alt menü'),
        'footer-sitemap' => $footer('sitemap', 'Çok sütunlu site haritası', 'Üst menünün her başlığı alt bağlantılarıyla bir sütun olur.',
            ['menu', 'menu_children', 'footer_menu', 'tagline', 'social'], ['menu'], 'Alt bağlantısı olmayan başlıklar tek sütunda toplanır.', 'Üst menü ve alt menü'),
        'footer-contact' => $footer('contact', 'İletişim odaklı', 'E-posta ve telefon başlık boyunda; adres, alt menü ve sosyal medya altta.',
            ['address', 'phone', 'email', 'footer_menu', 'social'], ['address'], 'Boş iletişim alanları atlanır.', 'İletişim bilgileri ve alt menü'),
        'footer-newsletter' => $footer('newsletter', 'Bülten alanlı', 'E-posta kaydı alt bilginin en büyük parçasıdır.',
            ['newsletter', 'newsletter_text', 'footer_menu', 'email', 'phone', 'social'], ['newsletter'], 'Bülten hizmeti bağlı değilse form ve metni hiç görünmez, bağlantılar kalır.', 'Bülten hizmeti'),
        'footer-donation' => $footer('donation', 'Bağış çağrılı', 'Vurgu renginde bir bağış çağrısı alt bilginin üzerine taşar.',
            ['donation', 'donation_text', 'address', 'phone', 'email', 'footer_menu', 'social'], ['donation'], 'Bağış adresi bağlı değilse çağrı görünmez, iletişim ve bağlantılar kalır.', 'Bağış adresi ve iletişim bilgileri'),
        'footer-masthead' => $footer('masthead', 'Yayın künyeli', 'Görev ve adlardan oluşan künye, kategori listesi ve yayın adresi.',
            ['imprint', 'categories', 'footer_menu', 'address', 'email', 'phone', 'social'], ['imprint'], 'Künye boşsa kategoriler ve iletişim öne geçer.', 'Künye satırları ve kategoriler'),
        'footer-signature' => $footer('signature', 'Büyük tipografili ajans imzası', 'Site adı ekranın bir kenarından diğerine uzanır.',
            ['signature', 'footer_menu', 'email', 'phone', 'social'], [], 'Kapanış cümlesi boşsa yalnızca bağlantılar ve ad görünür.', 'Site adı ve kapanış cümlesi'),
        'footer-hours' => $footer('hours', 'Adres ve çalışma saatleri', 'Ziyaretçi için adres, yol tarifi ve gün gün çalışma saatleri.',
            ['address', 'map_url', 'hours', 'phone', 'email', 'footer_menu'], ['address', 'hours'], 'Saatler boşsa adres bölümü genişler. Harita adresi yoksa yol tarifi görünmez.', 'Adres ve çalışma saatleri'),

        // Açılış alanı (15)
        'hero-text' => $hero('text', 'Metin ağırlıklı', 'Görselsiz. Başlık ekranın tamamını kullanır, metin sağ altta kalır.',
            ['title', 'text', 'link'], ['title'], 'Metin ve bağlantı boşsa yalnızca başlık görünür.', 'Serbest metin'),
        'hero-centered' => $hero('centered', 'Ortalanmış başlık', 'Ortalanmış metnin iki yanında farklı boyda iki görsel.',
            ['title', 'text', 'link', 'gallery'], ['title'], 'Görsel yoksa ortalanmış metin tek başına durur.', 'Serbest metin ve iki görsel'),
        'hero-fullbleed' => $hero('fullbleed', 'Tam ekran fotoğraf', 'Fotoğraf ilk ekranı kaplar, başlık alt kenarda.',
            ['title', 'text', 'link', 'image'], ['title', 'image'], 'Görsel yoksa marka rengi zemin kullanılır.', 'Serbest metin ve görsel', ['overlay' => true]),
        'hero-split' => $hero('split', 'İki sütunlu', 'Marka renginde zemin; solda metin, sağda görsel.',
            ['title', 'text', 'link', 'image'], ['title'], 'Görsel yoksa metin tek sütuna yayılır.', 'Serbest metin ve görsel'),
        'hero-cover' => $hero('cover', 'Asimetrik dergi kapağı', 'Dikey kapak görseli sağa taşar; başlık şeritler hâlinde üzerine biner, yanda sayının başlıkları.',
            ['title', 'text', 'link', 'image', 'articles'], ['title', 'image'], 'Haber yoksa kapak başlıkları görünmez. Görsel yoksa başlık tek başına kalır.', 'Görsel ve son haberler'),
        'hero-overlap' => $hero('overlap', 'Üst üste binen görsel ve metin', 'Metin paneli büyük görselin köşesine biner.',
            ['title', 'text', 'link', 'image'], ['title', 'image'], 'Görsel yoksa panel düz zeminde durur.', 'Serbest metin ve görsel'),
        'hero-headlines' => $hero('headlines', 'Manşet ve yan haberler', 'En yeni haber manşette, sonraki dört haber yanında.',
            ['title', 'text', 'articles'], ['title'], 'Tek haber varsa manşet tam genişliğe yayılır. Haber yoksa başlık ve metin kalır.', 'Yayındaki son 5 haber'),
        'hero-mosaic' => $hero('mosaic', 'Görsel mozaiği', 'Başlık, beş görselden kurulan ızgaranın bir taşıdır.',
            ['title', 'text', 'link', 'gallery'], ['title', 'gallery'], 'Izgara eldeki görsel sayısına göre kurulur. Görsel yoksa başlık taşı tek başına kalır.', 'Serbest metin ve 1-5 görsel'),
        'hero-campaign' => $hero('campaign', 'Kampanya çağrısı', 'Vurgu renginde zemin, görsel ve toplanan tutarı gösteren hedef çubuğu.',
            ['title', 'text', 'link', 'image', 'campaign'], ['title', 'link'], 'Hedef tutar boşsa çubuk görünmez, çağrı kalır.', 'Kampanya tutarları'),
        'hero-stats' => $hero('stats', 'İstatistik odaklı', 'Sağda dev rakamlardan bir döküm, solda kısa anlatım.',
            ['title', 'text', 'link', 'facts'], ['title', 'facts'], 'Rakam girilmemişse metin tek sütun olur.', 'Kısa bilgiler'),
        'hero-project' => $hero('project', 'Proje vitrini', 'Tek bir iş: büyük görsel, yanında künyesi ve ayrıntı kareleri.',
            ['title', 'text', 'link', 'image', 'facts', 'gallery'], ['title', 'image'], 'Künye ve ayrıntı kareleri boşsa görsel tam genişliğe yayılır.', 'Görsel, kısa bilgiler ve ek görseller'),
        'hero-event' => $hero('event', 'Etkinlik duyurusu', 'Gün ve ay görselin yerini alır; saat, yer ve kayıt bağlantısı yanında.',
            ['title', 'text', 'link', 'event', 'image'], ['title', 'event'], 'Tarih boşsa tarih alanı açılmaz. Etkinlik geçtiyse kayıt bağlantısı yerine bilgi notu görünür.', 'Etkinlik tarihi, yeri ve bağlantısı'),
        'hero-search' => $hero('search', 'Arama odaklı', 'Büyük bir arama alanı ve sık gidilen sayfalar.',
            ['title', 'text', 'links', 'search'], ['title', 'search'], 'Arama hizmeti bağlı değilse alan görünmez, hızlı bağlantılar büyür.', 'Arama hizmeti ve hızlı bağlantılar'),
        'hero-slides' => $hero('slides', 'Elle gezilen slaytlar', 'Ziyaretçinin düğmeyle, klavyeyle veya kaydırarak gezdiği kareler. Kendiliğinden ilerlemez.',
            ['title', 'text', 'slides'], ['title', 'slides'], 'Tek slaytta gezinme düğmeleri görünmez. Slayt yoksa başlık ve metin kalır.', 'Slaytlar'),
        'hero-panorama' => $hero('panorama', 'Kısa giriş ve geniş panoramik görsel', 'Başlık ve metin tek satırda, altında ekranı kaplayan yatay görsel.',
            ['title', 'text', 'link', 'image'], ['title', 'image'], 'Görsel yoksa yalnızca giriş satırı kalır.', 'Serbest metin ve görsel'),

        // Haber kartı (10)
        'card-stacked' => $card('stacked', 'Üstte görsel', 'Görsel, tür, başlık ve özet alt alta; üç sütunlu ızgara.',
            ['cover', 'summary', 'date'], [], 'Görseli olmayan haber başlıkla başlar.', 'Haber ve duyuru'),
        'card-thumb' => $card('thumb', 'Yatay küçük resim', 'Küçük kare görsel solda, başlık sağda. Çok haberi az yerde gösterir.',
            ['cover', 'date', 'category'], [], 'Görsel yoksa yerinde kategori renginde bir kare durur.', 'Haber ve duyuru'),
        'card-overlay' => $card('overlay', 'Görsel üstü başlık', 'Başlık dikey görselin üzerinde.',
            ['cover', 'date', 'category'], ['cover'], 'Görsel yoksa kart marka rengiyle dolar.', 'Görselli haber'),
        'card-numbered' => $card('numbered', 'Numaralı liste', 'Büyük sıra numaralı, görselsiz liste.',
            ['category', 'date'], [], 'Tek haberde de numara görünür.', 'Haber ve duyuru'),
        'card-feature' => $card('feature', 'Büyük manşet', 'İlk haber tam genişlikte manşet, diğerleri altında kısa başlıklar.',
            ['cover', 'summary', 'date', 'category'], ['cover'], 'Tek haberde yalnızca manşet görünür. Görsel yoksa manşet metni genişler.', 'Haber ve duyuru'),
        'card-dateline' => $card('dateline', 'Tarih sütunlu duyuru', 'Gün ve ay solda ayrı bir sütunda; duyuru panosu düzeni.',
            ['date', 'summary'], ['date'], 'Tarihi olmayan duyuruda sütun boş kalır, hiza bozulmaz.', 'Duyuru'),
        'card-author' => $card('author', 'Yazar odaklı', 'Köşe yazısı düzeni: yazarın portresi ve adı başlıktan önce gelir.',
            ['author', 'summary', 'date'], ['author'], 'Portre yoksa adın baş harfleri, yazar yoksa kategori görünür.', 'Yazarı olan haber'),
        'card-text' => $card('text', 'Görselsiz metin', 'Üstünde kategori renginde kalın çizgi olan dar metin sütunları.',
            ['summary', 'category', 'date'], [], 'Özeti olmayan haberde yalnızca başlık kalır.', 'Haber ve duyuru'),
        'card-cover' => $card('cover', 'Dergi kapağı', 'Her haber bir kapak: dikey görsel, büyük başlık, yatay raf.',
            ['cover', 'date', 'category'], ['cover'], 'Görsel yoksa kapak kategori rengiyle basılır.', 'Görselli haber'),
        'card-digest' => $card('digest', 'Özet ve kategori içeren yatay kart', 'Kategori rengi, başlık, özet ve görsel aynı satırda.',
            ['cover', 'summary', 'category', 'date'], ['summary'], 'Görsel yoksa metin satırın sonuna uzanır.', 'Haber ve duyuru'),
    ],

    // Alanların Türkçe adları (katalog).
    'field_labels' => [
        'title' => 'Başlık', 'text' => 'Metin', 'link' => 'Düğme', 'image' => 'Görsel', 'gallery' => 'Ek görseller',
        'facts' => 'Kısa bilgiler', 'slides' => 'Slaytlar', 'links' => 'Hızlı bağlantılar', 'event' => 'Etkinlik tarihi ve yeri',
        'campaign' => 'Kampanya tutarları', 'articles' => 'Son haberler', 'search' => 'Arama hizmeti',
        'newsletter' => 'Bülten hizmeti', 'donation' => 'Bağış adresi', 'menu' => 'Üst menü', 'menu_children' => 'Alt bağlantılar',
        'utility' => 'Yardımcı menü', 'footer_menu' => 'Alt menü', 'categories' => 'Haber kategorileri', 'phone' => 'Telefon',
        'email' => 'E-posta', 'address' => 'Adres', 'map_url' => 'Harita adresi', 'social' => 'Sosyal medya', 'hours' => 'Çalışma saatleri',
        'imprint' => 'Künye', 'tagline' => 'Kısa tanıtım', 'signature' => 'Kapanış cümlesi', 'donation_text' => 'Bağış çağrısı metni',
        'newsletter_text' => 'Bülten metni', 'cover' => 'Kapak görseli', 'summary' => 'Özet', 'date' => 'Yayın tarihi',
        'category' => 'Kategori', 'author' => 'Yazar',
    ],

    // Temanın site.json içinden değiştirebildiği CSS değişkenleri ve türleri.
    'tokens' => [
        ...array_fill_keys([
            'color-paper', 'color-ink', 'color-muted', 'color-line', 'color-tint', 'color-brand', 'color-on-brand',
            'color-accent', 'color-on-accent', 'color-focus', 'color-cat-1', 'color-cat-2', 'color-cat-3', 'color-cat-4',
            'color-cat-5', 'color-cat-6', 'color-on-cat',
        ], 'color'),
        'font-display' => 'font',
        'font-body' => 'font',
        ...array_fill_keys([
            'text-body', 'text-lead', 'text-heading', 'text-title', 'text-display', 'tracking-display',
            'spacing-gutter', 'spacing-section', 'spacing-grid', 'container-content', 'radius-media', 'radius-control',
            'focus-width', 'focus-offset',
        ], 'length'),
        ...array_fill_keys(['leading-body', 'text-title--line-height', 'text-heading--line-height', 'text-display--line-height', 'fit-ratio'], 'number'),
        ...array_fill_keys(['weight-title', 'weight-heading'], 'weight'),
    ],

    // Yazı tipi kimliği => CSS değeri. "system" dışındakilerin dosyası resources/css/fonts/ altındadır.
    'fonts' => [
        'system' => "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
        'bitter' => "'Bitter Variable', Georgia, serif",
        'bricolage-grotesque' => "'Bricolage Grotesque Variable', system-ui, sans-serif",
        'funnel-display' => "'Funnel Display Variable', system-ui, sans-serif",
        'hanken-grotesk' => "'Hanken Grotesk Variable', system-ui, sans-serif",
        'instrument-sans' => "'Instrument Sans Variable', system-ui, sans-serif",
        'newsreader' => "'Newsreader Variable', Georgia, serif",
        'schibsted-grotesk' => "'Schibsted Grotesk Variable', system-ui, sans-serif",
    ],
];
