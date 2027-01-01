# Kararlar, varsayımlar ve bilinen eksikler

## Uygulama

- Depo herkese açıktır ve kod MIT lisanslıdır. Gerçek müşteri dizini, adı veya kurulum bilgisi bu depoya konmadan önce bunun herkesçe görüleceği hesaba katılmalıdır.
- Depo boş olduğu için uygulama doğrudan proje köküne kuruldu; iç içe `twill-starter` dizini açılmadı.
- Sayfada "Sayfa düzeni" alanı var: ana sayfa, haber listesi ve iletişim birer kez seçilebilir. Haberlerin adresi, haber listesi sayfasının adresini izler.
- Yayın tarihi Twill'in yayın başlangıç alanıdır. Bütün kayıtlar evrensel saatle (UTC) durur, çünkü Twill'in tarih seçicisi böyle gönderir ve okur; yönetici seçerken kendi bilgisayarının saatini görür. Paneldeki saat dilimi sitede gösterilen saati belirler.
- `/en` yalnızca ana sayfanın yayında İngilizce çevirisi varsa açılır.
- Yönlendirme, o adreste yayında içerik yoksa uygulanır. Eski URL adları ve sondaki eğik çizgi de tek 301 ile çözülür.
- Bulunamayan adresler (404) yalnızca yol, sayı, son istek ve bağlantının yeriyle (sitede yol, dışarıda alan adı) tutulur; yedeğe girmez. Açık arayan tarama adresleri kaydedilmez. Panelden kapatılınca yazma durur.
- Sosyal ağ simgeleri Simple Icons'tan (CC0) alınıp sayfaya gömülür; ziyaretçi dışarıya istek göndermez.
- Panelin görünümü `resources/panel/twill.css` dosyasındadır; Twill'in kendi dosyaları değişmez. Yalnızca menü ve başlık parçaları Twill'in önerdiği yoldan (`resources/views/vendor/twill/`) yeniden yazılmıştır. Twill yükseltilince panel menüsü, sayfa düzenleme, medya penceresi ve blok düzenleyici gözle denenir; eşleşmeyen kural etkisiz kalır, panel çalışmayı sürdürür.
- Alpine.js eklenmedi. Menüler `<details>`, slaytlar yatay kaydırma ile JavaScript olmadan da çalışır. Araçların betiği yalnızca araç açıkken yüklenir.
- Form yanıtları panelde şifreli saklanır ve süresi dolunca silinir; günlüğe yazılmaz. Önceden hiç saklanmıyordu, e-posta gitmeyince mesaj kayboluyordu. E-posta gitmese de yanıt panelde durduğu için ziyaretçiye "gönderildi" denir, Özet ekranı yöneticiyi uyarır. Yanıt saklanmıyorsa gönderim hatası ziyaretçiye gösterilir.
- Eksik bırakılan alan yayını durdurmaz. Açılmış ama bilgisi eksik servis veya araç kapalı sayılır; eksik, bölümün yan sütununda ve kayıt iletisinde yazar. Yayını yalnızca çelişki durdurur: okunmayan renk, zorunlu kategoride izleme, çakışan adres, başlangıçtan önceki bitiş. İzin isteyen servis, bildirim, politika sayfası ve gözden geçirme tamamlanmadan ziyaretçide istek veya çerez üretmez.
- Yanıtları okuma yetkisi, form düzenleme yetkisinden ayrıdır. Yanıtlar panel yedeğine girmez: indirilen bir dosyayla kişisel veri çoğalmaz ve süresi dolan yanıt eski yedekten geri dönmez.
- SVG yüklenebilir ama olduğu gibi saklanmaz: `App\Support\Svg` yalnızca çizim öğelerini bırakır; betik, olay, dış adres ve gömülü HTML çıkarılır. Bütün yükleme yolları (panel, API, WordPress aktarımı) `MediaLibraryController` üzerinden geçer. Twill'in dosya kitaplığı da kapalıdır.
- `kuzey-atolye` kurmaca bir ikinci sitedir; yalıtımı denemek için vardır.

## Kurulum

- Kurulum ekranı, `.env` içindeki veritabanı parolasını sorar. Böylece yeni açılan adresi ilk bulan kişi siteyi üstlenemez.
- Ekranın kalıcı bir adresi yoktur; yönetici hesabı varsa hiç açılmaz. Kurulu sitede veritabanı kesintisi de ekranı açmaz. Durum `storage/app/kurulum.json` dosyasında durur; silinirse veritabanına bakılıp yeniden yazılır.
- Tarayıcıdan kurulan sitede sürüm yüklerken kendiliğinden yedek ve komutla geri dönüş yoktur; bunlar için SSH ile kurulum gerekir. İçerik yedeği [panelden](yedekler.md) alınır.
- Canlıda kurulum yalnızca HTTPS üzerinden yapılır, çünkü formda iki parola vardır.

## Arama motorları ve güvenlik başlıkları

- `seo-audit` skill'i ve SEOmator ile denetlendi. Uygulananlar: schema.org verisi, güvenlik başlıkları, sıkıştırma, derlenen dosyalara uzun önbellek, haberlerde değişiklik tarihi.
- Site sayfalarında yalnızca imzalı (nonce) betikler çalışır. Google Tag Manager açıkken bu kural konmaz; kapsayıcının ne yükleyeceği bilinemez.
- HSTS yalnızca canlı ortamda ve HTTPS üzerinde gönderilir, alt alan adlarını kapsamaz. Site HTTPS'e geçtikten sonra bir yıl HTTP'ye dönülemez.
- Bilerek uygulanmayanlar: paylaşım düğmeleri, `llms.txt`, `AGENTS.md` ve sayfaların Markdown sürümü. Arama sonuçlarına etkisi kanıtlı değildir; bakım yükü getirir.
- Denetim aracı "İçeriğe geç" bağlantısını Türkçe olduğu için, görsellerin `width` özniteliğini de duyarlı olduğu hâlde hata sayar. İkisi de yanlış alarmdır.
- `XSRF-TOKEN` çerezi betikten okunur; panel bunu kullandığı için `HttpOnly` değildir ve gizli bilgi taşımaz.

## Tasarım kütüphanesi

- Üst menü ve alt bilgi Görünüm yetkisi ister, editör göremez. `site.json` yalnızca ilk kurulumun varsayılanıdır; geçerli seçim veritabanındadır.
- `design` alanı boş olan eski bloklar sitenin varsayılan görünümünü kullanır. Yeni kolonlar boş bırakılabilir; eski sürüm aynı veritabanıyla çalışır.
- Görünüm değişince gizlenen alanlar kayıtta kalır, sitede gösterilmez.
- Arama, bülten ve bağış denetimleri, Entegrasyonlar bölümünden açılmadıkça hiçbir görünümde çıkmaz. Uygulamada bağış sistemi yoktur; yalnızca dış adrese bağlanır.
- Kırpma penceresindeki "Default" sekmesi Twill'den gelir ve çevrilemez. Eski görsellerde 16:9 kırpım yoksa 5:4 olan kullanılır.
- Kütüphane fotoğraflarının kaynakları `resources/library/gorseller/KAYNAKLAR.md` içindedir. Kütüphane canlı panelde de çalıştığı için pakete girerler, ama yalnızca Görünüm yetkisiyle açılırlar.

## Panel ayarları

- Ayarlar bölüm bölüm saklanır; her bölümün bir taslağı ve numaralı sürümleri vardır. Eski `menus` ve `site_settings` tabloları silinmedi: kod geri alınırsa eski sürüm onları kullanır. Yeni sürümde panelden yapılan değişiklik eski sürümde görünmez.
- Tema renkleri ve ölçüleri yayında sayfaya CSS değişkeni olarak yazılır. Editör ve yönetici serbest CSS, JavaScript veya takip kodu giremez.
- Servis parolaları ve anahtarları `APP_KEY` ile şifrelenir. `APP_KEY` kaybolursa yeniden girilir.
- E-posta servisleri için paket kurulmaz; Resend ve Unosend tek JSON isteği, Amazon SES imzalı tek istektir. AWS paketi bu tek istek için on binlerce dosya getirirdi.
- Panelde seçilebilen diller, `lang/<kod>/site.php` dosyası olan dillerdir. Ayrıntı: [diller.md](diller.md).
- Panel metninin anahtarı Türkçe cümlenin kendisidir (`lang/en.json`); ayrı bir anahtar listesi tutulmaz. Panelin dili yalnızca çeviri işlevini değiştirir, `app()->getLocale()` içerik dilinde kalır (`App\Panel\PanelLanguage`).
- Bildirim hataları, geçmiş işlemleri ve sürüm notları Türkçe saklanır, gösterilirken çevrilir.
- Ziyaretçi tarayıcı diline göre kendiliğinden yönlendirilmez: arama motorları ve paylaşılan bağlantılar için her adres hep aynı dili gösterir.
- Editöre açık blokların varsayılanı bütün bloklardır.
- Formun IP başına istek sınırı sunucuda kalır (`CONTACT_RATE_LIMIT`), çünkü güvenlik sınırıdır.

## Araçlar ve çerezler

- Zorunlu olmayan her kategori işaretsiz başlar. Üç düğme aynı boyut ve renktedir; bu eşitlik panelden bozulamaz.
- Tercih, siteye özgü bir çerezde durur. Sunucu kaydında rastgele kimlik, kategoriler, zaman, süre ve politika sürümü vardır; IP ve tarayıcı bilgisi yoktur. Süresi dolan kayıtlar Tercih kayıtları ekranındaki düğmeyle silinir; cron yoktur.
- Tercih sunucuya kaydedilemezse izin verilmemiş sayılır.
- Tag Manager, kapsayıcı için işaretlenen kategorilerin tamamına izin verilmeden yüklenmez. Kapsayıcının içinde hangi etiketlerin olduğu dışarıdan doğrulanamaz.
- Tarayıcı, başka alan adına ait çerezleri silemez. Tercih penceresi bunu açıkça yazar.
- %200 metinde büyük başlıklar ekran genişliğinin yüzde 7'siyle sınırlanır. Aksi hâlde uzun Türkçe sözcükler dar ekrana sığmaz. Tarayıcının kendi yakınlaştırması bundan etkilenmez.
- Erişilebilirlik paneli tek başına uygunluk sağlamaz.

## Twill panelinin erişilebilirliği

Uygulamanın kendi panel ekranları taramadan temiz geçti. Twill'in hazır ekranlarında kalanlar: adsız mobil menü düğmesi, adsız kaydırma bölgeleri, düşük kontrastlı alt bilgi ve yakınlaştırmayı kapatan görünüm etiketi. `vendor/` değiştirilmediği için duruyorlar.

## API

- Laravel Sanctum yerine tek tablolu küçük bir anahtar kullanılır: oturum, OAuth ve kullanıcı başına belirteç gerekmiyor, paket bakımı eklenmiyor.
- Anahtarın kapsamı ile sahibinin panel yetkisi birlikte aranır. Yeni işlem `App\Api\Operations` listesine eklenir; REST ve MCP aynı listeyi kullanır.
- Twill bir kaydı bütün olarak yazar; gönderilmeyen bloğu siler. Bu yüzden değişiklik, içeriğin son yayımlanmış sürümünün üstüne işlenir.
- Ayarlar API ile yalnızca taslağa yazılır. Yayımlamak, sonucu önizleyen bir kişinin işidir.

- MCP ucu paket kullanmadan yazıldı: durumsuz tek denetleyici yeterli, oturum ve akış gerektiren bölümler zaten yok. OAuth, sunucu tarafında ayrı bir yetkilendirme sistemi gerektirdiği için eklenmedi.

## Bildirimler (webhook)

- Kuyruk işçisi ve cron olmadığı için bildirim, yanıt ziyaretçiye gittikten sonra aynı süreçte gönderilir. `fastcgi_finish_request` veya LiteSpeed karşılığı olmayan sunucuda (ör. mod_php) istek, alıcının yanıtı kadar (en çok 5 saniye) açık kalır.
- Form bildirimi ziyaretçinin yazdıklarını taşımaz; yanıtlar sitenin dışına yalnızca bildirim e-postasıyla çıkar.
- Alan adı önce çözülür, bütün adresleri denetlenir ve bağlantı denetlenen IP'ye sabitlenir. Böylece ikinci DNS yanıtıyla iç ağa geçilemez.

## Yapay zekâ yardımı

- Üç servis için üç SDK yerine Laravel'in HTTP istemcisiyle yazılmış üç küçük sınıf kullanılır. Kullanılan tek işlem "metin gönder, JSON al"; üç paketin sürüm takibi bundan pahalı.
- Üretim akış hâlinde değil tek yanıtta gelir. Paylaşımlı hostingde açık bağlantı tutmak gerekmez; uzun sayfa çevirisi tarayıcıda parçalara bölünür.
- Claude'un reddedilen isteği başka modele geçiren `fallbacks` seçeneği beta olduğu için kullanılmaz; kullanıcı ret iletisini görür ve isteğini değiştirir.
- Twill'in hazır bir uzantı noktası olmadığından düğmeler, alanların Vue bileşenine dışarıdan bağlanır (`resources/panel/assistant.js`); özel Vue bileşeni ve Twill derlemesi yoktur. Twill sürümü yükseltilince ilk denenecek yerlerden biridir: alan bulunamazsa düğme çıkmaz, panelin kalanı çalışır.
- Üretilen zengin metin sunucuda düzenleyicinin kabul ettiği etiketlere indirilir.
- Gerçek Claude, OpenAI ve Gemini hesabıyla denenmedi; istek ve yanıt biçimleri servislerin belgelerinden alındı, testlerde istekler yakalandı.

## İki aşamalı giriş

- Twill'in hazır `users-2fa` özelliği kapalıdır. Sürüm 3.6'da kod denemesini sınırlamaz, parola sıfırlamadan sonra kod sormaz ve doğrulama alanı gönderilmeyen profil isteğiyle kapatılabilir.
- Denetim `RequireSecondStep` ara katmanındadır; oturum hangi yoldan açılırsa açılsın panelin bütün uçlarını kapatır. Kayıt `two_factor_logins` tablosundadır, Twill'in kullanıcı formu ona yazamaz.
- Kod üretimi Twill'in zaten kullandığı `pragmarx/google2fa`, kare `bacon/bacon-qr-code` ile sunucuda yapılır.

## Kopyalama

- Twill'in hazır kopyalama ucu kullanılır. `App\Repositories\BlockRepository`, Twill 3.6'nın belge bağlı bloğu kopyalarken verdiği veritabanı hatasını giderir; Twill düzeltince silinebilir (`CopyTest` belgeli bloğu dener).

## Alt sayfalar

- `pages.parent_id` tek alandır. Twill'in iç içe liste desteği (nestedset) ek sütun, ağaç onarımı ve sürükleyerek anında yayın getirdiği için kullanılmadı; seçim formdadır, taslak ve sürüme girer.
- Adresin son bölümü sayfayı tek başına belirler, çünkü Twill adres bölümlerini dil içinde tek tutar. Eski adres için kayıt tutulmaz: önceki bölümler bir sayfanın şimdiki veya eski adresiyse güncel adrese 301 verilir.

## Tablo, sütun, alıntı ve akordeon

- Tablo, Twill düzenleyicisinin hazır tablo aracıyla yazılır; özel panel bileşeni yoktur. Sitedeki başlık, yaslama ve kaydırma `RichTextTable` içinde kurulur, düzenleyicinin stili alınmaz.
- Tablo yalnızca kendi bloğunda vardır; "Zengin metin" araç çubuğuna eklenmez.
- Akordeon, tarayıcının `<details>` öğesidir.

## Fotoğraf galerisi

- Büyük görünüm tarayıcının `<dialog>` öğesidir; hazır galeri kütüphanesi eklenmedi. Zemini temadan bağımsız siyahtır, fotoğrafın rengiyle yarışmaz.
- Dizilimler tasarım kaydına (`config/designs.php`) girmez; bloğun kendi seçeneğidir.

## Belgeler

- Twill'in dosya kütüphanesi kullanılır; ayrı bir belge modülü yoktur. Twill türü yalnızca tarayıcıda denetlediğinden sunucu denetimi `DocumentUploadRequest` sınıfındadır.
- Silinen dosya görsellerin tersine diskten de silinir: kaldırılan bir belgenin eski adresinden açılmaya devam etmesi beklenmez.
- Belgeler herkese açık dizinde durur. Üyeye özel indirme, üyelik sistemi olmadığından yoktur.

## Site içi arama

- Arama, `search_texts` tablosundaki sadeleştirilmiş metinde yapılır. Tablo içerikten yeniden üretilir; boşaltılması veri kaybettirmez.
- Kayıt değişince metni silinir, eksik metinler bir sonraki aramada üretilir. Böylece kuyruk, cron ve sürüm yükseltmede ayrı bir komut gerekmez.
- MySQL'in tam metin dizini kullanılmadı: Türkçe karakterleri ve sözcük içini aynı biçimde eşlemiyor, en kısa sözcük sınırı sunucu ayarına bağlı.
- Yeni bir blok ayrıca tanıtılmaz; çevrilebilen her alanı aranır.

## Panelden yedek

- Döküm PHP ile alınır; süreç işlevleri ve `mysqldump` kimi hostinglerde kapalıdır.
- Dosyada SQL değil satırlar durur ve dosya imzalıdır. Yüklenen bir yedek veritabanında komut çalıştıramaz.
- Hesaplar ve gizli değerler dışarıda kalır: dosya sızarsa parola vermez, eski yedek kapatılmış bir hesabı geri açmaz, geri yükleyen yönetici dışarıda kalmaz.
- Tablolar `TRUNCATE` ile değil, tek işlem içinde silinip yazılır. Yarıda kesilen iş eski içeriği bırakır.
- Farklı tablo yapısındaki yedek yüklenmez; aradaki migration'ların veri dönüşümleri atlanmış olurdu.

## WordPress aktarımı

- Kaynak, WordPress'in kendi dışa aktarım dosyasıdır. Eski sitenin veritabanına, REST API'sine veya parolasına gerek yoktur; kapalı site de aktarılabilir.
- İş birkaç saniyelik adımlara bölünür ve adımı açık duran panel sayfası ister. Kuyruk ve cron gerektirmeden uzun iş böyle yürür.
- Önce bütün sayfalar ve haberler boş açılır, metinler sonra yazılır. İç bağlantılar böylece henüz sırası gelmemiş sayfaya da bağlanır.
- Kayıtlar eski sitedeki numaralarıyla eşlenir. İkinci aktarım yalnızca yenileri ekler; güncelleme yapmaz, çünkü panelde düzeltilen metin ezilirdi.
- Sayfa oluşturucular eklenti eklenti tanıtılmaz; kısa kodların nitelik adlarından ve HTML yapısından okunur. Düzen değil içerik taşınır.
- Menü ve site adı yayımlanmaz, taslağa yazılır. Kategoriler haberlerin görünmesi için gerektiğinden, yarım kalmış taslak yoksa hemen yayımlanır.
- Geri alma için ayrı bir düzenek yoktur; aktarımdan önce zorunlu alınan yedek kullanılır.

## Dağıtım

- Paket tar.gz dosyasıdır ve elle yüklenir. CI'ın canlı sunucu erişimi yoktur.
- Çalışan sürüm iki yerde tutulur: sunucuda `deployments.log`, depoda `deploy/installations.json`. İkincisi elle güncellenir. Bu dosyaya gizli değer yazılmaz.
- Betik son üç sürümü (ve her zaman bir öncekini) saklar.

## Panelde İngilizce kalan metinler

Twill 3.6.0 bu metinleri derlenmiş JavaScript veya PHP içinde sabit yazıyor. `vendor/` değiştirilmediği için dil dosyasıyla çevrilemiyorlar:

- "Your submission could not be validated, please fix and retry" uyarısı ve oturum/istek hataları
- Yükleme penceresindeki "File size", çoklu görsel alanındaki "Attach images", "Uploading", "Upload Error", "Cancel" ve uzantı uyarısı
- Kullanıcı listesindeki Name, Email, Role, Last Login başlıkları ve "Publisher" rol adı
- Kullanıcı sayfasındaki "Registered at", "Last login at", "Resend registration email"
- "Remove from bulk edit", "Made with Twill", "Source code"

Zengin metindeki bağlantı penceresinin Save ve Cancel düğmeleri de İngilizcedir: Twill iki düğme için aynı çeviri anahtarını kullanıyor, çevrilince ikisi de "Kaydet" olur.

## Bağımlılıklar

Twill 3.6.0 dört terk edilmiş paketi zorunlu kılıyor: `league/flysystem-azure-blob-storage`, `matthewbdaly/laravel-azure-storage`, `microsoft/azure-storage-blob`, `microsoft/azure-storage-common`. Azure kullanılmıyor ve bilinen açık bildirilmedi. CI bunları raporlar ama durmaz; açık bildirilirse durur.
