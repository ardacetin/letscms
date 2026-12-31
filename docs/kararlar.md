# Kararlar, varsayımlar ve bilinen eksikler

## Uygulama

- Depo boş olduğu için uygulama doğrudan proje köküne kuruldu; iç içe `twill-starter` dizini açılmadı.
- Sayfada "Sayfa düzeni" alanı var: ana sayfa, haber listesi ve iletişim birer kez seçilebilir. Haberlerin adresi, haber listesi sayfasının adresini izler.
- Yayın tarihi Twill'in yayın başlangıç alanıdır. Tarihler `SITE_TIMEZONE` ile saklanır ve gösterilir, çünkü Twill paneli saat dilimi çevirmez. Kurulumdan sonra bu değeri değiştirmeyin.
- `/en` yalnızca ana sayfanın yayında İngilizce çevirisi varsa açılır.
- Yönlendirme, o adreste yayında içerik yoksa uygulanır. Eski URL adları ve sondaki eğik çizgi de tek 301 ile çözülür.
- Alpine.js eklenmedi. Menüler `<details>`, slaytlar yatay kaydırma ile JavaScript olmadan da çalışır. `resources/js/site.js` yalnızca Esc, dışarı tıklama ve slayt düğmelerini ekler.
- Form mesajı veritabanına veya günlüğe yazılmaz. SMTP hatasında ziyaretçiye hata gösterilir; mesaj saklanmadığı için yeniden gönderilmesi gerekir.
- SVG yükleme kapalıdır (içinde betik taşıyabilir). Logo için PNG veya WebP kullanın. Twill'in dosya kitaplığı da kapalıdır.
- `kuzey-atolye` kurmaca bir ikinci sitedir; yalıtımı denemek için vardır.

## Tasarım kütüphanesi

- Üst menü ve alt bilgi geliştirici ayarıdır, editör göremez. Seçimler ayrı bir "tema" anahtarına değil, var olan `site.json` dosyasına yazılır.
- `design` alanı boş olan eski bloklar sitenin varsayılan görünümünü kullanır. Yeni kolonlar boş bırakılabilir; eski sürüm aynı veritabanıyla çalışır.
- Görünüm değişince gizlenen alanlar kayıtta kalır, sitede gösterilmez.
- Uygulamada arama, bülten ve bağış sistemi yoktur. `services` içinde dış adres verilmedikçe bu denetimler görünmez.
- Kırpma penceresindeki "Default" sekmesi Twill'den gelir ve çevrilemez. Eski görsellerde 16:9 kırpım yoksa 5:4 olan kullanılır.
- Katalog fotoğraflarının kaynakları `tasarim-kutuphanesi/gorseller/KAYNAKLAR.md` içindedir. Müşteri paketine girmezler.

## Dağıtım

- Paket tar.gz dosyasıdır ve elle yüklenir. CI'ın canlı sunucu erişimi yoktur.
- Çalışan sürüm iki yerde tutulur: sunucuda `deployments.log`, depoda `deploy/installations.json`. İkincisi elle güncellenir. Bu dosyaya gizli değer yazılmaz.
- Betik son üç sürümü (ve her zaman bir öncekini) saklar.

## Panelde İngilizce kalan metinler

Twill 3.6.0 bu metinleri derlenmiş JavaScript veya PHP içinde sabit yazıyor. `vendor/` değiştirilmediği için dil dosyasıyla çevrilemiyorlar:

- "Your submission could not be validated, please fix and retry" uyarısı ve oturum/istek hataları
- Yükleme penceresindeki "Uploading", "Upload Error", "Cancel" ve uzantı uyarısı
- Kullanıcı listesindeki Name, Email, Role, Last Login başlıkları ve "Publisher" rol adı
- Kullanıcı sayfasındaki "Registered at", "Last login at", "Resend registration email"
- "Remove from bulk edit", "Made with Twill", "Source code"

Zengin metindeki bağlantı penceresinin Save ve Cancel düğmeleri de İngilizcedir: Twill iki düğme için aynı çeviri anahtarını kullanıyor, çevrilince ikisi de "Kaydet" olur.

## Bağımlılıklar

Twill 3.6.0 dört terk edilmiş paketi zorunlu kılıyor: `league/flysystem-azure-blob-storage`, `matthewbdaly/laravel-azure-storage`, `microsoft/azure-storage-blob`, `microsoft/azure-storage-common`. Azure kullanılmıyor ve bilinen açık bildirilmedi. CI bunları raporlar ama durmaz; açık bildirilirse durur.
