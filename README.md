# Ortak Twill uygulaması

Bütün müşteri siteleri bu tek özel depodan çıkar. Her müşterinin kendi hosting hesabı, kurulumu, veritabanı ve dosyaları olur. Bir kurulum yalnızca bir siteye hizmet verir ve hangisi olduğunu `.env` içindeki `SITE_KEY` belirler.

| Bileşen | Sürüm |
| --- | --- |
| PHP | 8.4 |
| Laravel | 13.50 |
| Twill | 3.6.0 |
| MySQL | 8.0 (testler MariaDB 11.8'de de geçiyor) |
| Tailwind CSS / Vite | 4.3 / 8.4 (yalnızca derlemede) |
| Node.js | 22 (yalnızca derlemede, sunucuda gerekmez) |

Diğer belgeler:

- [Yeni site kurma ve sürüm yükleme](docs/dagitim.md)
- [Hostinger ve Plesk ayarları](docs/hosting.md)
- [Tasarım kütüphanesi: seçim, tema ayarları, yeni bileşen](docs/tasarim-kutuphanesi.md)
- [Kararlar, varsayımlar ve bilinen eksikler](docs/kararlar.md)
- [Yol haritası](docs/yol-haritasi.md)

## Yerel kurulum

Gerekenler: PHP 8.4, Composer 2, Node.js 22 ve MySQL 8. Aşağıdaki adımlar boş bir veritabanı içindir. Twill zaten kurulu ve ayarlı olduğu için `php artisan twill:install` **çalıştırmayın**; ayar dosyalarının üzerine yazabilir.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Boş bir veritabanı ve kullanıcı açın, sonra `.env` içinde şunları doldurun: `SITE_KEY` (`letsdigital` veya `kuzey-atolye`), `APP_NAME`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `CONTACT_RECIPIENT`.

```bash
composer twill-assets        # panelin hazır dosyaları (public/assets)
php artisan migrate --seed   # tablolar ve üst/alt menü, site ayarı kayıtları
php artisan storage:link
php artisan site:admin       # ilk yönetici; parola gizli sorulur
php artisan site:demo        # isteğe bağlı örnek içerik
npm run build
php artisan site:check
php artisan serve
```

Site `http://localhost:8000`, panel `http://localhost:8000/admin` adresinde açılır.

`site:demo` ikinci kez çalıştırıldığında var olan kayıtlara dokunmaz ve yeni kopya oluşturmaz. Canlı ortamda `--force` olmadan çalışmaz.

`.env` içinde `MAIL_MAILER=array` olduğu sürece hiçbir e-posta gönderilmez. `log` kullanmayın; mesaj gövdesini günlüğe yazar.

### Tasarım kataloğu

`http://localhost:8000/tasarim-kutuphanesi`

Yukarıdaki kurulumdan sonra ayrıca bir şey gerekmez; `npm run build` katalogu da derler. Görünümleri değiştirirken `php artisan serve` ile birlikte `npm run dev` çalıştırın. 43 görünümü inceleyip tek sayfada birleştirebilir, seçimi müşterinin temasına kopyalayabilirsiniz. En kısa tema yapılandırması:

```json
{
    "key": "ornek-yayin",
    "locales": ["tr"],
    "design": {
        "header": "header-newspaper",
        "footer": "footer-masthead",
        "hero": { "default": "hero-headlines", "allowed": ["hero-headlines", "hero-cover"] },
        "card": { "default": "card-digest", "allowed": ["card-digest", "card-numbered"] },
        "tokens": { "color-brand": "#a3121f", "font-display": "schibsted-grotesk" }
    }
}
```

Dosya `resources/sites/<anahtar>/site.json` olarak kaydedilir. Var olan siteleri bozmadan [yeni görünüm eklemek](docs/tasarim-kutuphanesi.md#yeni-görünüm-eklemek) için: yeni kimlik kullanın, eskisini silmeyin, her site anahtarıyla derleyip bakın.

Katalog yalnızca `APP_ENV=local` iken açılır ve müşteri paketine girmez.

### Site değiştirmek

`SITE_KEY` değerini değiştirip **başka bir veritabanı** kullanın ve `npm run build` komutunu yeniden çalıştırın. Derlenen dosyalar yalnızca o siteye aittir; `site:check` uyuşmazlığı gösterir.

## Kullanıcılar

`php artisan site:admin` bir süper yönetici açar. Depoda örnek parola yoktur. Editörleri yönetici panelden ekler ve rolünü "Editör" yapar.

| | Yönetici | Editör |
| --- | --- | --- |
| Sayfa, haber, menü, medya | evet | evet |
| Site ayarları, yönlendirmeler | evet | hayır |
| Kullanıcılar | evet | hayır |

Kısıtlar yalnızca menüden gizlenmez, sunucuda da uygulanır.

Panelden kullanıcı daveti e-posta gönderir; önce SMTP ayarlarını yapın.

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

## Dizinler

```
app/, config/, routes/        ortak kod
resources/views/              ortak Blade görünümleri ve bloklar
    components/designs/       kütüphanedeki 43 görünüm
resources/css/app.css         ortak stil ve tema değişkenleri
config/designs.php            görünümlerin tek kayıt listesi
resources/sites/<anahtar>/    yalnızca o siteye özel dosyalar
    site.json                 anahtar, diller, tasarım seçimi, hizmetler, kategoriler
    theme.css                 renk, yazı tipi, köşe, boşluk
    views/                    ortak görünümü ezen dosyalar (isteğe bağlı)
    demo/                     örnek içerik (isteğe bağlı)
tasarim-kutuphanesi/          yerel katalog; örnek içerik ve fotoğraflar
lang/vendor/twill/tr/         panel çevirisi
bin/package                   yerelde/CI'da dağıtım paketi üretir
bin/site                      sunucuda kurulum, sürüm, geri alma
deploy/installations.json     hangi kurulum hangi sürümde
```

`resources/sites/<anahtar>/views/blocks/hero.blade.php` dosyası, ortak `resources/views/blocks/hero.blade.php` yerine yalnızca o sitede kullanılır. Örnek: `kuzey-atolye`.

## Güncellemeler

Dependabot her hafta Composer ve npm, her ay GitHub Actions için çekme isteği açar. Otomatik birleştirme ve otomatik dağıtım yoktur. CI geçtikten sonra güncellemeyi yerelde veya test kurulumunda panelden deneyin, `main` dalına alın, etiketleyin ve [önce pilot sitede](docs/dagitim.md#sürüm-yükleme) uygulayın.

Twill güncellendikten sonra `composer twill-assets` çalıştırın. Paketleme betiği bunu kendisi yapar.
