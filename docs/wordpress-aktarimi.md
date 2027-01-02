# WordPress'ten içerik aktarma

**Kullanıcılar ve geçmiş > WordPress'ten aktar.** Yalnızca yönetici açar. Terminal ve cron gerekmez; PHP'nin `xmlreader`, `dom`, `zip` ve `gd` eklentileri gerekir. Eski siteye yazılmaz, yalnızca dosyaları okunur.

## Adımlar

1. Eski sitede **Araçlar > Dışa aktar > Tüm içerik** ile XML dosyasını indirin.
2. Dosyayı panelden yükleyin. Birden çok dosya varsa hepsini ekleyin.
3. Eski site kapalıysa veya görselleri vermiyorsa `wp-content/uploads` dizininin ZIP dosyasını da ekleyin.
4. **Dosyayı oku** deyin. Siteye henüz bir şey yazılmaz.
5. Hangi türün sayfa, haber veya duyuru olacağını, dilleri, ana sayfayı, menüleri ve yayın durumunu seçin. Önerilenler işaretlidir.
6. **Yedek al ve aktarımı başlat** deyin. Yedek alınamazsa aktarım başlamaz.
7. Raporu okuyun, menüyü denetleyin, site adı taslağını önizleyip yayımlayın.

Sunucunun yükleme sınırını aşan dosyayı hosting dosya yöneticisiyle `storage/app/private/wordpress-aktarim` dizinine koyun; listede görünür (paketle kurulumda `uygulama/storage/...`, betikle kurulumda `shared/storage/...`).

Aktarım pencere açıkken birkaç saniyelik adımlarla sürer. Pencere kapanırsa iş kaybolmaz, ekran yeniden açılınca kaldığı yerden devam eder.

## Neler taşınır?

| WordPress | Bu sitede |
| --- | --- |
| Sayfalar ve üst sayfaları | Sayfalar; adres en fazla üç düzey |
| Yazılar, tarihleri, yazar adları | Haberler ve duyurular |
| Eklentilerin kendi içerik türleri (etkinlik, proje, ürün tanıtımı) | Kendi [içerik türü](icerik-turleri.md); isterseniz sayfa, haber veya duyuru |
| Kategoriler | Haber kategorileri; çok kullanılan önce gelir |
| Görseller, alternatif metin, açıklama, öne çıkan görsel | Medya kütüphanesi ve kapak |
| PDF, Word, Excel, PowerPoint | Dosyalar ve "Belgeler" bloğu |
| Gutenberg, klasik düzenleyici, WPBakery, Divi, Elementor metinleri | Aynı sırada bloklar: metin, tek görsel, sütun, kart, düğme, galeri, tablo, alıntı, akordeon, video, belge, form. Sütun genişliği, zemin rengi ve görselin sayfadaki genişliği korunur |
| Contact Form 7 ve WPForms | Formlar; sorular, seçenekler, alıcı, sayfadaki yeri |
| Menüler, alt bağlantılar | Menüler; seçilen yerdeki bağlantıların yerine geçer ve yayımlanır. "Hepsi taslak olsun" seçildiyse taslağa yazılır. Eski temanın elle konmuş dil düğmesi ("English") alınmaz, sitede kendiliğinden vardır. Aynı dilde birden çok üst menü varsa en son düzenlenen önerilir. Üst menü, adları ve üç alt kademesiyle olduğu gibi gelir; "#" adresli başlık yalnızca altındakileri açar. Düz listelenen yardımcı ve alt menüde "2025" gibi satırların başına üstündeki başlık eklenir |
| Yoast, Rank Math, AIOSEO, SEOPress başlık ve açıklaması, "dizine ekleme" işareti | SEO alanları |
| Polylang ve WPML çevirileri | Aynı sayfanın dilleri |
| Eski adresler, eski kısa adlar, kategori sayfaları | 301 yönlendirmeleri |
| Metin içindeki iç bağlantılar | Yeni adresler |
| Eklentilerin özel alanları | İsteğe bağlı: içerik türünde ayrı alan. Sayfa ve haberde yeri olmayan alanlar raporda adıyla yazılır; tema ve SEO eklentisinin teknik ayarları alınmaz |
| Site adı ve kısa tanıtım | Genel ayarlar taslağı |

## Sayfa düzeni

Sayfa oluşturucuyla (WPBakery, Elementor, Divi) veya Gutenberg sütunlarıyla yapılmış sayfanın satırı, rengi ve görsel genişliği XML dosyasında eksiktir. Aktarım bu yüzden eski sitenin herkese açık sayfasını ve o sayfa için üretilmiş stil dosyasını da okur; eski site aktarım boyunca açık kalmalıdır. WordPress REST API'si kapalıysa içerik sayfanın kendisinden alınır. Okunamayan sayfa dosyadaki metinden kurulur.

- Kenardan kenara görsel kenardan kenara, yarım sütun yarım sütun kalır. Temanın sayfa başındaki renkli veya görselli başlık bandı ilk bölüm olur.
- Yazı tipi, üst menü ve alt bilgi alınmaz; bunlar Görünüm bölümünden gelir. Sekmeler akordeona döner.
- Kendi başlığı olan sayfada "Sayfa başlığını gösterme" işaretli gelir.
- Görseli veya videosu dile göre değişen bölüm yalnızca kendi dilinde görünür.
- İki dilde zemini veya görselleri farklı olan bölümler birleştirilmez; her dil kendi bölümünü gösterir.
- Haberin ilk görseli kapağıyla aynıysa bir kez gösterilir. Alt yazılı görsel yerinde kalır.
- Degrade zemin ilk rengiyle gelir. Zemin görselinin üstünde başka görsel veya sütun varsa zemin görseli ayrı bölüm olur.

Her oluşturucunun gerçek çıktısından alınmış bir örneği `WordPressImportTest::builders()` içinde durur. Yeni bir sitede düzen bozuk gelirse önce o sayfanın kısaltılmış, kurgusal metinli örneğini oraya ekleyin, sonra `app/WordPress/Layout.php` veya `Stylesheet.php` dosyasını düzeltin; böylece aynı sorun sonraki sitede tekrarlanmaz. Canlı sitede sayfayı elle düzeltmek sonraki aktarımı düzeltmez.

### Tasarımı yeniden almak

Aktarım bittikten sonra aynı ekranda **Tasarımı yeniden al** düğmesi durur. Sayfa, haber ve içerik türü kayıtlarının blokları eski sitedeki hâliyle yeniden kurulur. Başlık, adres, menü ve yayın durumu değişmez; dosya yüklemek gerekmez. Önce yedek alınır. Panelde düzenlediğiniz ve eski sitede açık olmayan sayfalar olduğu gibi kalır, nedenleri raporda yazar.

## Özel yazı türleri

"Yeni içerik türü" seçilen her yazı türü için panelde bir tür açılır. Adresi eski sitedekiyle aynıdır (`/portfolio/...`), sınıflamaları kategori olur. Eski adresteki dil bölümü (`/en/`, `/language/en/`) bu sitenin kendi dil önekine döner. Aynı adreste bir sayfanız varsa o sayfa liste olarak kalır, kayıtlar altında açılır. Özel alanlar işaretlenirse ACF alanları değerlerine göre metin, sayı, tarih, görsel, galeri, seçim veya bağlantı alanına dönüşür. ACF'nin iç içe yapıları (repeater, flexible content) aktarılmaz.

Kayıtlar daha önce sayfa olarak aktarıldıysa aynı XML'i yeniden yükleyip o tür için "Yeni içerik türü" seçin. Sayfalar metni, görselleri ve sizin düzeltmelerinizle taşınır, eski adresler yönlenir, eski hâlleri sayfaların çöp kutusunda kalır. Alt sayfası olan, menüde kullanılan veya yayımlanmamış taslağı olan sayfa yerinde kalır; rapor nedenini yazar.

Taslak, özel ve parolalı içerik taslak olarak gelir. İleri tarihli yazı kendi tarihinde yayımlanır.

## Neler taşınmaz?

- Kullanıcı hesapları ve parolalar. Yazının yazar adı taşınır, hesabı taşınmaz.
- Yorumlar ve etiketler; sitede karşılıkları yoktur. Etiket sayfaları haber listesine yönlenir.
- Yazı tipleri, üst menü ve alt bilgi tasarımı, bileşenler (widget), açılır pencereler, hareketler. Kaydırmalı alanın içindeki metin ve görsel alınır.
- Siteye yüklenmiş video ve ses dosyaları. YouTube videoları taşınır.
- Sipariş, üyelik, form yanıtı ve ürün stoğu gibi eklenti verileri. Dosyada varsa okunmaz, yalnızca türü ve sayısı raporda yazar.
- Contact Form 7 ve WPForms dışındaki formlar; rapor hangi sayfada olduklarını yazar.

Bir kayıt aktarılamazsa aktarım durmaz; kayıt, nedeni ve panel bağlantısı raporda görünür.

## Güvenli kullanım

- Siz içerik türüne taşımayı seçmedikçe var olan içerik değişmez. Sitede zaten ana sayfa varsa eskisi standart sayfa olarak gelir. Değişen menünün eski hâli Menüler > Yayın ve sürümler ekranındadır. Menüsü gelmemiş bir aktarımda aynı XML'i yeniden yükleyin; yalnızca eksikler gelir.
- Aynı dosya yeniden aktarılırsa daha önce gelenler atlanır, panelde yaptığınız düzeltme ezilmez. Aktarılamamış görseller yeniden denenir.
- Geri almak için Yedekler ekranındaki **WordPress aktarımından önce** yedeğini geri yükleyin. Yedek aktarımdan sonra yapılan değişiklikleri de geri alır.
- İş bitince yüklenen dosyalar ve ham içerik silinir. Yorumcuların ve kullanıcıların e-posta adresleri veritabanına hiç yazılmaz.
- Dosyalar yalnızca açık internetteki adreslerden indirilir; iç ağ adresleri reddedilir. Dosya başına sınır 64 MB'dir.
- Aktarım sırasında webhook bildirimi gönderilmez.

## Aktarımdan sonra

1. Sayfa oluşturucuyla yapılmış sayfaları açıp düzenini gözden geçirin.
2. Formların alıcısını ve teşekkür metnini denetleyin, deneme yanıtı gönderin.
3. Site yeni alan adına geçmeden yapılan aktarımda, menüdeki tam adresli bağlantıları denetleyin; rapor bunları işaretler.
4. Eski siteyi kapatmadan önce raporda "Aktarılamadı" yazan dosyaları elle yükleyin.

Aynı anda tek aktarım çalışır. Deneme makinesinde 5.000 yazılık, görselsiz bir dosya 5 saniyede okundu, 6,5 dakikada aktarıldı; paylaşımlı hostingde ve görsel indirirken daha uzun sürer.
