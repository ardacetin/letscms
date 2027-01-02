# letscms

Kurum, vakıf, stüdyo ve yayın siteleri için açık kaynak web sitesi uygulaması. Menüden çereze, formdan e-posta servisine kadar her ayar Türkçe panelden değiştirilir; siteyi yönetmek için koda dokunmanız gerekmez.

Let's Digital geliştirir ve kendi müşteri sitelerinde kullanmak için tasarladı. Lisansı [MIT](LICENSE): indirebilir, değiştirebilir, ticari işlerinizde kullanabilirsiniz.

![Örnek site: koyu yeşil açılış alanı ve sarı düğme](docs/gorseller/site-letsdigital.webp)

Neyin nasıl denendiği [özellik tablosunda](#bütün-özellikler), denenmeyenler [bilinen eksiklerde](docs/kararlar.md) yazar.

## Neden var?

- **Az bakım.** Eklenti yok. Bütün siteler aynı kodun aynı sürümünü kullanır; güncelleme tek paketle yüklenir, sorun çıkarsa önceki sürüme dönülür.
- **Sıradan hosting yeter.** PHP 8.4 ve MySQL 8 olan paylaşımlı hostingde çalışacak biçimde yazıldı. Sunucuda Node.js, Redis, Docker, kuyruk işçisi veya cron istemez.
- **Tarayıcıdan kurulum.** Veritabanı bilgilerini `.env` dosyasına yazıp siteyi açarsınız; gerisini kurulum ekranı sorar.
- **Önce taslak, sonra yayın.** Her ayar taslakta değişir, gerçek sayfada önizlenir, yayımlanır ve geri alınabilir.
- **Site başına ayrı kurulum.** Her sitenin veritabanı, medyası, yedeği ve anahtarları ayrıdır.

## Neler yapar?

| | |
| --- | --- |
| **Tasarım** | 43 hazır görünüm (üst menü, açılış alanı, haber kartı, alt bilgi), 3 hazır ön ayar, renk ve yazı tipi seçimi, yetersiz kontrastı yayından önce yakalayan denetim |
| **İçerik** | Sayfa, haber, duyuru, tablo, galeri, alıntı ve akordeonla birlikte 15 içerik bloğu, menüler, medya kitaplığı, ileri tarihli yayın, sürüm geçmişi |
| **Formlar** | 22 satır türü, hazır şablonlar, koşullu sorular, adımlar, dosya yükleme, puanlama, otomatik yanıt, süre ve kayıt sınırı, panelde şifreli saklanan yanıtlar ve CSV |
| **E-posta ve bülten** | SMTP, Resend, Amazon SES, Unosend; Mailchimp ve MailerLite |
| **İçerik türleri ve özel alanlar** | Portfolyo, ekip, referans, etkinlik gibi türler panelden tanımlanır; 19 alan türü, kategoriler, liste ve ayrıntı sayfaları |
| **Site içi arama** | Sayfa, haber ve duyurularda; Türkçe karakter ve büyük harf fark etmez, dış servis gerekmez |
| **Belgeler** | PDF, Word, Excel, PowerPoint ve OpenDocument; liste bloğunda, düğmede ve menüde, her dile ayrı dosya |
| **Diller** | Türkçe, İngilizce, Almanca, Fransızca, İspanyolca, Rusça, Arapça; sağdan sola yazım. Panel Türkçe veya İngilizce |
| **Gizlilik** | Çerez tercihleri; izin verilmeden ölçüm, video ve harita servislerine istek gitmez |
| **Ziyaretçi araçları** | Erişilebilirlik paneli, duyuru bandı, hızlı iletişim, yukarı dön düğmesi |
| **SEO** | Üst veriler, paylaşım görseli, yapısal veri, site haritası, 301 yönlendirmeleri |
| **Bağlantılar** | REST API, imzalı webhook, yapay zekâ araçları için MCP sunucusu |
| **Yapay zekâ** | Metin alanlarında yazma, düzeltme, özetleme, çeviri, SEO ve görselden alternatif metin; site sahibinin kendi Claude, ChatGPT veya Gemini anahtarıyla |
| **WordPress'ten geçiş** | Sayfa, yazı, görsel, belge, menü, form, SEO alanı, çeviri ve eski adresler panelden aktarılır; öncesinde yedek alınır |
| **Yönetim** | Bölüm bölüm yetki, iki aşamalı giriş, panelden yedek alma ve geri yükleme, değişiklik geçmişi, eşzamanlı kayıt koruması, siteler arasında taşınan ayar paketi |

Uygulama kurum sitesi ve orta ölçekli yayın için düşünüldü. Mağaza, üyelik sistemi, eklenti pazarı ve tema mağazası yoktur; bunlar planlanmıyor.

## Panel

**Sayfa oluşturucu.** Üst menü, açılış alanı, haber kartı ve alt bilgiyi seçin, üç genişlikte görün, tek düğmeyle temaya uygulayın.

![Sayfa oluşturucu: solda seçimler, sağda canlı örnek](docs/gorseller/panel-sayfa-olusturucu.webp)

| Tasarım kütüphanesi | Form oluşturucu |
| --- | --- |
| ![43 görünümün listesi](docs/gorseller/panel-tasarim-kutuphanesi.webp) | ![İletişim formunun soruları](docs/gorseller/panel-form-olusturucu.webp) |
| **Sayfa düzenleme** | **Çerez tercihleri** |
| ![Ana sayfanın alanları ve blokları](docs/gorseller/panel-sayfa.webp) | ![Çerez bildiriminin yerleşim ve renk ayarları](docs/gorseller/panel-cerez.webp) |

**Yapay zekâ yardımı.** Öneriyi önce okur, isterseniz düzeltir, sonra alana yerleştirirsiniz.

![Özet alanı için hazırlanan öneri ve sağda sayfa çevirisi düğmeleri](docs/gorseller/panel-yapay-zeka.webp)

**Özet.** Açılış ekranından sayfa ekler, son düzenlediğiniz içeriğe döner, neyin eksik kaldığını görürsünüz. Panel, sitenin marka rengini alır.

![Panelin özet ekranı](docs/gorseller/panel-ozet.webp)

## Şablonlar

Aynı uygulama, aynı içerik modeli; fark yalnızca paneldeki seçimlerdir. "Dalgakıran" ve "Kuzey Atölye" kurgusal kimliklerdir.

| Ferah stüdyo | Sık yayın |
| --- | --- |
| ![Tam ekran fotoğraf üzerinde büyük başlık](docs/gorseller/sablon-ferah-studyo.webp) | ![Gazete başlığı, renkli kategori şeridi ve manşet](docs/gorseller/sablon-sik-yayin.webp) |
| **Sakin kurum** | **Dalgakıran** |
| ![Tırnaklı başlık ve mavi açılış alanı](docs/gorseller/sablon-sakin-kurum.webp) | ![Büyük proje fotoğrafı ve künye](docs/gorseller/sablon-dalgakiran.webp) |
| **Kuzey Atölye** | **Erişilebilirlik paneli** |
| ![Ahşap dokulu açılış ve lacivert kutu](docs/gorseller/site-kuzey-atolye.webp) | ![Metin boyutu, kontrast ve hareket seçenekleri](docs/gorseller/site-erisilebilirlik.webp) |

| Telefonda ana sayfa | Telefonda form | Telefonda Kuzey Atölye |
| --- | --- | --- |
| ![Örnek sitenin telefon görünümü](docs/gorseller/telefon-site.webp) | ![Yıldızlı puan ve öneri ölçeği olan anket](docs/gorseller/telefon-form.webp) | ![Kuzey Atölye telefon görünümü](docs/gorseller/telefon-atolye.webp) |

## Kendi sitenizde kullanmak

1. Depoyu kopyalayın ve aşağıdaki [yerel kurulumu](#yerel-kurulum) yapın.
2. `resources/sites/` altında sitenize bir dizin açın: [Depoda siteyi tanımlayın](docs/dagitim.md#1-depoda-siteyi-tanımlayın).
3. Paketi üretip hostinge yükleyin: [Dağıtım](docs/dagitim.md). SSH gerekmez.
4. Siteyi tarayıcıda açıp kurulumu tamamlayın, sonra her şeyi panelden düzenleyin.

Çerez, aydınlatma ve form izin metinleri başlangıç önerisidir; yayından önce hukuk danışmanınıza gösterin.

## Belgeler

| Kurmak ve işletmek | Kullanmak | Bağlamak |
| --- | --- | --- |
| [Kurulum ve sürüm yükleme](docs/dagitim.md) | [Tasarım kütüphanesi](docs/tasarim-kutuphanesi.md) | [API](docs/api.md) |
| [cPanel, Plesk ve Hostinger](docs/hosting.md) | [Formlar](docs/formlar.md) | [Webhook](docs/webhook.md) |
| [Kararlar ve bilinen eksikler](docs/kararlar.md) | [E-posta servisleri](docs/eposta.md) | [MCP](docs/mcp.md) |
| [Yol haritası](docs/yol-haritasi.md) | [Bülten](docs/bulten.md), [Diller](docs/diller.md), [Arama](docs/arama.md), [Belgeler](docs/belgeler.md), [İçerik blokları](docs/bloklar.md), [İçerik türleri](docs/icerik-turleri.md), [İki aşamalı giriş](docs/giris.md), [Yedekler](docs/yedekler.md), [WordPress'ten aktarma](docs/wordpress-aktarimi.md) | [Yapay zekâ yardımı](docs/yapay-zeka.md) |

## Teknoloji

| Bileşen | Sürüm |
| --- | --- |
| PHP | 8.4 |
| Laravel | 13.50 |
| Twill | 3.6.0 |
| MySQL | 8.0 (testler MariaDB 11.8'de de geçiyor) |
| Tailwind CSS / Vite | 4.3 / 8.4 (yalnızca derlemede) |
| Node.js | 22 (yalnızca derlemede, sunucuda gerekmez) |

## Yerel kurulum

Gerekenler: PHP 8.4, Composer 2, Node.js 22 ve MySQL 8. Aşağıdaki adımlar boş bir veritabanı içindir. Twill zaten kurulu ve ayarlı olduğu için `php artisan twill:install` **çalıştırmayın**; ayar dosyalarının üzerine yazabilir.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Boş bir veritabanı ve kullanıcı açın, sonra `.env` içinde şunları doldurun: `SITE_KEY` (`letsdigital` veya `kuzey-atolye`), `APP_NAME`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. `APP_NAME` ve `CONTACT_RECIPIENT` yalnızca ilk kurulumun başlangıç değerleridir; sonra panelden yönetilir.

```bash
composer twill-assets        # panelin hazır dosyaları (public/assets)
php artisan storage:link
npm run build
php artisan serve
```

`http://localhost:8000` adresini açın. Kurulum ekranı tabloları, başlangıç ayarlarını, iletişim formunu ve yönetici hesabını oluşturur. Panel `http://localhost:8000/admin` adresindedir. İsteğe bağlı örnek içerik: `php artisan site:demo`. Denetim: `php artisan site:check`.

Aynı işi terminalden yapmak için `php artisan migrate --seed` ve `php artisan site:admin` çalıştırın.

`site:demo` ikinci kez çalıştırıldığında var olan kayıtlara dokunmaz ve yeni kopya oluşturmaz. Canlı ortamda `--force` olmadan çalışmaz.

Canlı ortam dışında panelde e-posta servisi seçilmiş olsa bile kullanılmaz; `.env` içinde `MAIL_MAILER=array` olduğu sürece hiçbir e-posta gönderilmez. `log` kullanmayın; mesaj gövdesini günlüğe yazar.

### Site değiştirmek

`SITE_KEY` değerini değiştirip **başka bir veritabanı** kullanın ve `npm run build` komutunu yeniden çalıştırın. Derlenen dosyalar yalnızca o siteye aittir; `site:check` uyuşmazlığı gösterir.

## Paneli kullanmak

Siteye ait her ayar panelden değiştirilir; dosya, terminal veya yeniden derleme gerekmez. Değiştirmek için alanları düzenleyip **Kaydet ve yayınla** düğmesine basın; site hemen değişir. Sayfa, haber, form ve yönlendirmelerde de ilk düğme budur.

Yayımlamadan önce bakmak isterseniz:

1. Düğmenin yanındaki oktan **Taslak olarak kaydet** seçin. Site değişmez.
2. **Kayıtlı taslağı önizle** ile gerçek sayfayı üç genişlikte görün. Önizleme ölçüm, video, harita ve e-posta çağrısı başlatmaz.
3. **Yayın ve sürümler** ekranı neyin değiştiğini gösterir; **Yayımla** siteyi değiştirir.

Yayını engelleyen bir sorun (ör. okunmayan renk) varsa veya yayın form yanıtlarını kalıcı olarak silecekse değişiklik taslakta kalır ve bu ekran kendiliğinden açılır. Eski hâle dönmek için aynı ekrandaki **Sürümler** listesinden eski sürümü taslağa alıp yayımlayın.

İki kişi aynı bölümü açtıysa ikinci kayıt reddedilir ve değişen alanlar gösterilir. **Geçmiş** kimin neyi ne zaman değiştirdiğini gösterir; kullanıcıya, işleme, bölüme ve tarihe göre süzülür; parola gibi değerler hiçbir kayıtta görünmez.

### Tasarımı değiştirmek

`http://localhost:8000/admin/tasarim-kutuphanesi` (Görünüm > Tasarım kütüphanesi)

1. 43 görünümü aile süzgeci ve Türkçe aramayla inceleyin.
2. **Sayfa oluştur** ekranında dört aileden seçip birleşimi 390, 768 ve 1440 pikselde deneyin. İsterseniz seçimi adlandırıp ayar grubu olarak saklayın.
3. **Uygula ve yayınla** siteyi hemen değiştirir; **Taslağa uygula** önce önizlemek içindir. Renk, yazı tipi, ölçü ve editöre açık görünümler Görünüm > Tema ayarları ekranındadır.
4. Önceki tasarıma Sürümler listesinden dönülür; içerik kaybolmaz.

Üretimde de yalnızca Görünüm yetkisi olan kullanıcıya açıktır. Kurgusal "Dalgakıran" ve "Körfez Günlüğü" kimlikleri yalnızca geliştirme ortamında görünür. Yeni bileşen eklemek: [docs/tasarim-kutuphanesi.md](docs/tasarim-kutuphanesi.md#yeni-görünüm-eklemek).

### Bütün özellikler

Yetki sütunundaki ad, Kullanıcılar > Roller ve yetkiler ekranındaki bölümdür. Her bölümde görme, düzenleme, yayımlama ve geri alma ayrı ayrı verilir. Başlangıçta yönetici bütün bölümlerde, editör yalnızca İçerik bölümünde yetkilidir.

Sonuç sütunu 31 Aralık 2026 denemesidir. **O** otomatik test, **T** Chromium ile gerçek panel ve site denemesi demektir. Tarayıcı denemeleri paketten kurulan temiz bir sitede, canlı kipinde yapıldı.

| Özellik | Panel yolu | Yetki | Varsayılan | Sonuç |
| --- | --- | --- | --- | --- |
| İlk kurulum: sunucu denetimi, tablolar, site adı, yönetici | Kurulum bitene kadar bütün adresler | `.env` içindeki veritabanı parolasını bilen | Kurulunca kalkar | O, T geçti; paketten, HTTPS ve Apache ile |
| Panel menüsü (İçerik, Site, Sistem) ve ayar ekranları: her konu kendi sekmesinde, sekmede alanların sitede göründüğü yer; kapalı aracın alanları gizlidir, değerleri korunur | Bütün ayar ekranları | Giriş yapan herkes (kendi bölümleri) | Açık | O, T geçti |
| Durum özeti, sayfa ve haber ekleme, son düzenlenen içerik | Panel açılış sayfası | Giriş yapan herkes (kendi bölümleri) | Açık | O, T geçti |
| Panelin görünümü: solda menü, sitenin marka rengi | Görünüm > Tema ayarları > Marka zemini | Görünüm | Site paletinin rengi; beyazda okunmayan renk panelde kullanılmaz | O, T geçti |
| Site adı, adres, logo, simge, iletişim, sosyal hesaplar | Genel ayarlar | Genel ayarlar | Ad ve adres kurulumdan, gerisi boş | O, T geçti |
| Sosyal hesapların görünümü: isim, logo veya ikisi; tek renk veya orijinal renk | Genel ayarlar > Sosyal hesaplar | Genel ayarlar | Yalnızca isim | O, T geçti |
| Diller, varsayılan dil, saat dilimi: 7 hazır dil, sağdan sola yazım ([docs/diller.md](docs/diller.md)) | Genel ayarlar | Genel ayarlar | Kurulumun dilleri, Türkçe, Europe/Istanbul | O, T geçti |
| Panelin dili: Türkçe veya İngilizce; kurulum ekranı ve API iletileri de ([docs/diller.md](docs/diller.md)) | Genel ayarlar; kişisel seçim kullanıcı profilinde | Genel ayarlar; profilde kullanıcının kendisi | Kurulum ekranında seçilen dil | O, T geçti |
| Bakım modu ve erişim mesajı | Genel ayarlar | Genel ayarlar | Kapalı | O geçti |
| Haber kategorileri, sayfa başına kayıt, editöre açık bloklar | Genel ayarlar > İçerik seçenekleri | Genel ayarlar | Kategori yok, 9, sekiz blok açık | O geçti |
| Tasarım kütüphanesi, ön ayarlar, ayar grupları | Görünüm > Tasarım kütüphanesi | Görünüm | 43 görünüm, 3 hazır ön ayar | O, T geçti |
| Üst menü, alt bilgi, mobil menü | Görünüm > Tema ayarları | Görünüm | Sitenin `site.json` seçimi | O, T geçti |
| Renk, yazı tipi, boyut, boşluk, köşe, genişlik | Görünüm > Tema ayarları | Görünüm | Sitenin `theme.css` değerleri | O, T geçti |
| Eksik bırakılan servis veya araç yayını durdurmaz; tamamlanana kadar sitede çalışmaz, panel eksiği yazar | Bütün ayar bölümleri | Bölümün yetkisi | Her zaman açık | O, T geçti |
| Yetersiz kontrastı yayından önce engelleme | Görünüm > Tema ayarları > Yayına hazırla | Görünüm | Her zaman açık | O geçti |
| Sayfa, haber, duyuru, blok, ana sayfa atama, yayın tarihi | Sayfalar; Haberler ve duyurular | İçerik | Boş | O, T geçti |
| Medya, kırpma, alternatif metin | Medya | İçerik | Boş; JPG, PNG, WebP, GIF ve temizlenerek saklanan SVG | O geçti, T kısmen |
| Üst, yardımcı ve alt menü; üst menüde başlığın altında üç kademe; her satırda hedefin türü (sayfa, belge, adres, yalnızca başlık) | Menüler | Menüler | Boş; eski menüler olduğu gibi kalır | O, T geçti |
| Erişilebilirlik paneli | Site araçları > Erişilebilirlik | Site araçları | Kapalı | O, T geçti |
| Duyuru bandı | Site araçları > Duyuru bandı | Site araçları | Kapalı | O, T geçti |
| Hızlı iletişim | Site araçları > Hızlı iletişim | Site araçları | Kapalı | O, T geçti |
| Yukarı dön | Site araçları > Yukarı dön düğmesi | Site araçları | Kapalı, eşik 900 piksel | O, T geçti |
| Çerez bildirimi, metinler, kategoriler, envanter, süreler | Site araçları > Çerez tercihleri | Gizlilik ve çerezler | Bant; servis yokken yalnızca bilgi | O, T geçti |
| Ziyaretçi tercih kayıtları | Site araçları > Tercih kayıtları | Gizlilik ve çerezler | 730 gün saklanır; kaydın kendisi değiştirilemez | O geçti |
| Analytics 4, Tag Manager, Meta Pixel | Entegrasyonlar > Bağlı servisler | Entegrasyonlar | Kapalı | O, T geçti; istekler yakalandı, gerçek hesapla denenmedi |
| YouTube, Google Maps | Entegrasyonlar > Bağlı servisler | Entegrasyonlar | Kapalı | O, T geçti; gerçek servisle denenmedi |
| Bülten: Mailchimp, MailerLite veya dış kayıt adresi; alt bilgide ve sayfa bloğunda ([docs/bulten.md](docs/bulten.md)) | Entegrasyonlar > Bağlı servisler > Bülten | Entegrasyonlar | Kapalı; alan sitede görünmez | O, T geçti; istekler yakalandı, gerçek hesapla denenmedi |
| Belge kütüphanesi, "Belgeler" bloğu, düğme ve menüden belgeye bağlantı ([docs/belgeler.md](docs/belgeler.md)) | Medya > Dosyalar; Sayfalar ve Haberler; Menüler | İçerik; menüde Menüler | Boş; blok eklenmedikçe sitede bir şey değişmez | O, T geçti |
| İçerik türü tanımlama: özel alanlar, adres, liste görünümü, sıralama ([docs/icerik-turleri.md](docs/icerik-turleri.md)) | Genel ayarlar > İçerik türleri | Genel ayarlar | Tür yoktur; eklenmedikçe sitede bir şey değişmez | O, T geçti |
| İçerik türünün kayıtları ve kategorileri | Türün adı | İçerik | Kayıt taslak açılır | O, T geçti |
| İçerik listesi bloğu | Sayfalar, Haberler ve kayıtlar > İçerik Ekle | İçerik | Blok eklenmedikçe sitede bir şey değişmez | O, T geçti |
| Fotoğraf galerisi bloğu: üç dizilim, açıklama, büyük görünüm ([docs/bloklar.md](docs/bloklar.md)) | Sayfalar ve Haberler > İçerik Ekle | İçerik | Blok eklenmedikçe dosyası yüklenmez | O, T geçti |
| Tek görsel (kenardan kenara dâhil) ve düğme blokları; her blokta bölüm zemini, boşluk ve görüneceği dil ([docs/bloklar.md](docs/bloklar.md)) | Sayfalar ve Haberler > İçerik Ekle | İçerik | Zeminsiz; blok eklenmedikçe sitede bir şey değişmez | O, T geçti |
| Sayfa başlığını gizleme ([docs/bloklar.md](docs/bloklar.md)) | Sayfalar > sayfa | İçerik | Kapalı; başlık görünür | O, T geçti |
| Tablo, sütun, alıntı ve akordeon blokları; Excel ve Word'den tablo yapıştırma ([docs/bloklar.md](docs/bloklar.md)) | Sayfalar ve Haberler > İçerik Ekle | İçerik | Blok eklenmedikçe sitede bir şey değişmez | O, T geçti |
| Alt sayfalar: `/kurumsal/ekibimiz` gibi üç düzeye kadar adres, sayfa yolu, eski adresten yönlendirme ([docs/bloklar.md](docs/bloklar.md#alt-sayfalar)) | Sayfalar > sayfa > Üst sayfa | İçerik | Bütün sayfalar ana düzeydedir | O, T geçti |
| Sayfa ve haber kopyalama ([docs/bloklar.md](docs/bloklar.md#kopyalama)) | Sayfalar ve Haberler listesi > satır menüsü > Çoğalt | İçerik (düzenleme) | Kopya taslaktır, kendi adresini alır | O, T geçti |
| Site içi arama: yayındaki sayfa, haber ve duyurular; her dilde ayrı sonuç sayfası ([docs/arama.md](docs/arama.md)) | Entegrasyonlar > Bağlı servisler > Arama ve bağış | Entegrasyonlar | Kapalı; arama alanı görünmez | O, T geçti |
| Dış arama ve bağış adresi | Entegrasyonlar > Bağlı servisler | Entegrasyonlar | Boş; denetim sitede görünmez | O geçti |
| Yapay zekâ yardımı: Claude, ChatGPT veya Gemini; yazma, düzeltme, özet, çeviri, SEO, alternatif metin ([docs/yapay-zeka.md](docs/yapay-zeka.md)) | Entegrasyonlar > Yapay zekâ | Ayar: yalnızca yönetici. Kullanım: yönetici ve, açıksa, editörler | Kapalı; ayda 500 istek | O, T geçti; istekler yakalandı, gerçek hesapla denenmedi |
| API açma ve istek sınırı ([docs/api.md](docs/api.md)) | Entegrasyonlar > API ve MCP erişimi | Yalnızca yönetici | Kapalı; anahtar başına dakikada 60 istek | O geçti |
| MCP: yapay zekâ araçları ([docs/mcp.md](docs/mcp.md)) | Entegrasyonlar > API ve MCP erişimi | Yalnızca yönetici | Kapalı | O geçti; resmî istemci kitaplığıyla iki protokol kuşağı denendi |
| API anahtarları: açma, izin, süre, iptal | Entegrasyonlar > API anahtarları | Yalnızca yönetici | Boş; süre 90 gün önerilir | O, T geçti |
| Bildirimler (webhook): üç adres, olay seçimi, imza ([docs/webhook.md](docs/webhook.md)) | Entegrasyonlar > Bildirimler (webhook) | Yalnızca yönetici | Kapalı | O geçti; yerel TLS sunucusuyla denendi |
| Bildirim kayıtları: deneme, yeniden gönderme | Entegrasyonlar > Bildirim kayıtları | Yalnızca yönetici | Kayıtlar 30 gün | O, T geçti |
| Form oluşturucu: 22 satır türü, hazır şablonlar, koşullu sorular, adımlar, dosya, otomatik yanıt, süre ve sınır, sayfa bloğu ([docs/formlar.md](docs/formlar.md)) | Formlar > Formlar | Formlar | Ad, e-posta, mesaj alanlı bir form | O, T geçti; gerçek posta kutusuyla denenmedi |
| Form yanıtları: şifreli saklama, okundu durumu, dosya indirme, CSV, silme, saklama süresi ([docs/formlar.md](docs/formlar.md#form-yanıtları)) | Formlar > Form yanıtları ve Yanıtların saklanması | Form yanıtları | Açık, 180 gün; süresiz seçilebilir, form bazında kapatılabilir | O, T geçti |
| E-posta servisi: SMTP, Resend, Amazon SES veya Unosend; gönderici, bildirim şablonu, deneme iletisi; hesap tanımlı değilse Özet ekranında uyarı ([docs/eposta.md](docs/eposta.md)) | Entegrasyonlar > E-posta gönderimi | Yalnızca yönetici | Sunucudaki `.env` hesabı | O, T geçti; istekler yakalandı, gerçek hesapla denenmedi |
| Üst veriler, paylaşım görseli, arama motoru, site haritası | SEO ve yönlendirmeler > Arama motoru ayarları | SEO ve yönlendirmeler | Canlıda açık, diğer ortamlarda kapalı | O, T geçti |
| Yapısal veri (kurum, haber, sayfa yolu) ve kurum türü | SEO ve yönlendirmeler > Arama motoru ayarları | SEO ve yönlendirmeler | Açık; tür "Kurum veya şirket" | O, T geçti |
| Bulunamayan sayfalar (404): adres, sayı, nereden; tek tıkla yönlendirme | SEO ve yönlendirmeler > Bulunamayan sayfalar; kapatma Arama motoru ayarları'nda | SEO ve yönlendirmeler | Açık; en çok 1000 adres, 90 gün; kişisel bilgi yok | O, T geçti |
| 301 yönlendirmeleri | SEO ve yönlendirmeler > Yönlendirmeler | SEO ve yönlendirmeler | Boş | O, T geçti |
| Kullanıcılar | Kullanıcılar > Kullanıcılar | Yalnızca yönetici | Kurulumda açılan ilk yönetici | O, T geçti |
| Siteyi sıfırlama: üç ayrı onay, site adı ve parola; önce yedek ([docs/yedekler.md](docs/yedekler.md#siteyi-sıfırlama)) | Bakım > Siteyi sıfırla | Yalnızca yönetici | Yok; her seferinde onaylanır | O, T geçti |
| Rol yetkileri | Kullanıcılar > Roller ve yetkiler | Yalnızca yönetici | Editör: İçerik | O, T geçti |
| İki aşamalı giriş ([docs/giris.md](docs/giris.md)) | Özet > Hesabınız > İki aşamalı giriş; zorunluluk: Kullanıcılar > Giriş güvenliği | Herkes kendi hesabı; zorunluluk ve sıfırlama yalnızca yönetici | İsteğe bağlı | O, T geçti |
| Yedek alma ve geri yükleme ([docs/yedekler.md](docs/yedekler.md)) | Bakım > Yedekler; Otomatik yedek | Yalnızca yönetici | Otomatik yedek kapalı; açılınca son 5 | O, T geçti |
| WordPress'ten aktarma: sayfa, yazı, medya, menü, form, SEO, çeviri, eski adresler, özel yazı türleri ve ACF alanları ([docs/wordpress-aktarimi.md](docs/wordpress-aktarimi.md)) | Bakım > WordPress'ten aktar | Yalnızca yönetici | Kendiliğinden çalışmaz; önce yedek alır | O, T geçti; gerçek bir WordPress sitesiyle denendi |
| WordPress'ten gelen sayfaların tasarımını yeniden alma ([docs/wordpress-aktarimi.md](docs/wordpress-aktarimi.md#tasarımı-yeniden-almak)) | Bakım > WordPress'ten aktar | Yalnızca yönetici | Kendiliğinden çalışmaz; önce yedek alır, panelde düzenlenen sayfaya dokunmaz | O, T geçti |
| Geçmiş (kullanıcı, işlem, bölüm ve tarih süzgeci) ve sürümler | Kullanıcılar > Geçmiş; her bölümde Sürümler | Bölümün geri alma yetkisi | Açık | O, T geçti |
| Ayar paketi dışa ve içe aktarma | Bakım > Ayar paketi | Yalnızca yönetici | - | O, T geçti |

Sunucuda kalanlar: `SITE_KEY`, `APP_KEY`, veritabanı bilgileri, dağıtım erişimi ve formun IP başına istek sınırı (`CONTACT_RATE_LIMIT`).

### Kullanıcılar

İlk yöneticiyi kurulum ekranı açar. Erişim kaybolursa `php artisan site:admin` yeni bir süper yönetici oluşturur. Depoda örnek parola yoktur. Editörleri yönetici panelden ekler ve rolünü "Editör" yapar.

Kısıtlar yalnızca menüden gizlenmez, sunucuda da uygulanır. Rolü yalnızca yönetici değiştirir. Paneli yönetebilen son hesap silinemez, kapatılamaz ve rolü düşürülemez. Kayıtlı bir servis parolasını silmek yayını etkilediği için yayımlama yetkisi ister.

Panelden kullanıcı daveti e-posta gönderir; önce e-posta ayarlarını yapın.

## Testler

Testler ayrı ve boş bir veritabanı ister. Adı `_test` ile bitmeyen veritabanında çalışmayı reddeder, çünkü her test tabloları sıfırlar.

```bash
# .env.testing (Git'e girmez)
DB_DATABASE=twill_starter_test
DB_USERNAME=...
DB_PASSWORD=...
```

```bash
composer test
composer lint
SITE_KEY=letsdigital npm run build
SITE_KEY=kuzey-atolye npm run build
```

Yeni bir ayar veya araç eklendiğinde yukarıdaki tabloya satırı da eklenir; ölçütler [CLAUDE.md](CLAUDE.md) içindedir.

## Dizinler

```
app/, config/, routes/        ortak kod
resources/views/              ortak Blade görünümleri ve bloklar
    components/designs/       kütüphanedeki 43 görünüm
resources/css/app.css         ortak stil ve tema değişkenleri
config/designs.php            görünümlerin, ölçülerin ve yazı tiplerinin tek listesi
app/Settings/Sections/        panel bölümleri; her alan burada tanımlanır
resources/library/            kütüphanenin örnek içeriği, fotoğrafları, hazır ön ayarları
resources/panel/              panel ekranlarının stil ve betikleri
resources/sites/<anahtar>/    yalnızca o siteye özel dosyalar
    site.json                 anahtar ve ilk kurulumun varsayılanları
    theme.css                 temanın varsayılan renk, yazı tipi, köşe ve boşlukları
    views/                    ortak görünümü ezen dosyalar (isteğe bağlı)
    demo/                     örnek içerik (isteğe bağlı)
tasarim-kutuphanesi/          geliştirme ortamının iki kurgusal kimliği; pakete girmez
lang/vendor/twill/tr/         panel çevirisi
bin/package                   yerelde/CI'da dağıtım paketi üretir
bin/site                      sunucuda kurulum, sürüm, geri alma
deploy/installations.json     hangi kurulum hangi sürümde
```

`resources/sites/<anahtar>/views/blocks/hero.blade.php` dosyası, ortak `resources/views/blocks/hero.blade.php` yerine yalnızca o sitede kullanılır. Örnek: `kuzey-atolye`.

## Güncellemeler

Dependabot her hafta Composer ve npm, her ay GitHub Actions için çekme isteği açar. Otomatik birleştirme ve otomatik dağıtım yoktur. CI geçtikten sonra güncellemeyi yerelde veya test kurulumunda panelden deneyin, `main` dalına alın, etiketleyin ve [önce pilot sitede](docs/dagitim.md#sürüm-yükleme) uygulayın.

Twill güncellendikten sonra `composer twill-assets` çalıştırın. Paketleme betiği bunu kendisi yapar.

## Katkı

Hata ve önerilerinizi [Issues](https://github.com/ardacetin/letscms/issues) bölümüne yazın. Kod gönderecekseniz `main` dalından kısa ömürlü bir dal açın, [Testler](#testler) bölümündeki dört komutu çalıştırın ve çekme isteği oluşturun. Tasarım ve kod kuralları [CLAUDE.md](CLAUDE.md) içindedir: her yeni ayar panelden yönetilir, taslağı ve geri alması vardır, testiyle gelir.

Güvenlik açığı bulduysanız ayrıntısını herkese açık yazmayın; konu açıp yalnızca size nasıl ulaşılacağını belirtin.

## Lisans

Kod [MIT](LICENSE) lisanslıdır. Kapsamadıkları:

- Tasarım kütüphanesinin örnek fotoğrafları [Unsplash lisansıyla](resources/library/gorseller/KAYNAKLAR.md) kullanılır.
- Yazı tipleri SIL Open Font License, Twill ise Apache 2.0 lisanslıdır.
- Let's Digital adı ve logosu Let's Digital'e aittir; kendi sitenizde kendi adınızı kullanın.
