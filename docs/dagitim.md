# Dağıtım

İki ayrı iş vardır:

- [Yeni site kurma](#yeni-site-kurma): boş hosting hesabında bir kez yapılır. SSH olmadan [tarayıcıdan da kurulur](#sshsız-kurulum).
- [Sürüm yükleme](#sürüm-yükleme): çalışan siteye yeni etiket yüklenir. İçeriğe, medyaya ve `.env` dosyasına dokunmaz.

Bütün siteler `main` dalındaki aynı etiketleri kullanır. Müşteri dalı, çatal veya depo kopyası açılmaz.

## Sürüm çıkarmak

```bash
git switch main && git pull
git tag -a v1.0.0 -m "İlk sürüm"
git push origin v1.0.0
```

Etiketler değiştirilmez. Hata varsa yeni etiket çıkar.

## Paket üretmek

Girdi site anahtarı ve etikettir:

```bash
bin/package letsdigital v1.0.0 --target-key letsdigital
```

`--target-key` isteğe bağlıdır; sunucudaki `SITE_KEY` değerini yazarsanız eşleşmeyen paket hiç üretilmez. Aynı işi GitHub'da **Actions > Dağıtım paketi** ile yapabilirsiniz; o iş akışı sunucuya bağlanmaz, yalnızca paketi verir.

Çıktı `dist/` dizinindedir:

- `letsdigital-v1.0.0-web.zip`: dosya yöneticisiyle yüklenir, tarayıcıdan kurulur. SSH gerekmez.
- `letsdigital-v1.0.0.tar.gz` ve `.sha256`: sunucuda `site` betiğiyle yüklenir. Otomatik yedek ve komutla geri dönüş sağlar.

Betik şu durumlarda paket üretmeden durur: anahtar geçersiz veya etikette yok, site `deploy/installations.json` içinde kayıtlı değil, etiket yok veya `main` dalında değil, derleme başka siteye ait, pakette başka sitenin dosyası var.

Pakette Git geçmişi, testler, belgeler, `.env` ve diğer sitelerin dosyaları bulunmaz.

Paketi sunucuya yüklemeden önce deneyin. Prova, paketi hostingdeki düzeniyle boş bir veritabanına kurar: `APP_KEY` boştur, `exec` ve `symlink` gibi işlevler kapalıdır. Kurulum ekranını, paneli, komut satırını ve görselleri denetler. CI de her değişiklikte aynı provayı yapar.

```bash
# Adı _test ile biten veritabanının bütün tabloları silinir.
DB_HOST=localhost DB_DATABASE=prova_test DB_USERNAME=… DB_PASSWORD=… php tests/prova.php dist/letsdigital-v1.0.0-web.zip
```

## Sunucudaki düzen

```
<kök>/
    current -> releases/v1.0.0    çalışan sürüm
    releases/                     son sürümler
    shared/.env                   gizli değerler, sürümler arasında korunur
    shared/storage/               medya, oturum, önbellek, günlük; korunur
    backups/                      veritabanı ve medya yedekleri
    deployments.log               yüklenen ve geri alınan sürümler
```

Bu düzen SSH ile kurulumda oluşur; tarayıcıdan kurulan sitede `public_html` ve `uygulama` dizinleri vardır. Alan adının kökü `<kök>/current/public` olmalıdır. Ayrıntı: [hosting.md](hosting.md).

## Yeni site kurma

### 1. Depoda siteyi tanımlayın

Kısa ömürlü bir dalda:

1. `resources/sites/<anahtar>/site.json`:
   ```json
   { "key": "yeni-site", "locales": ["tr"] }
   ```
   İngilizce gerekiyorsa `["tr", "en"]` yazın.
2. `resources/sites/<anahtar>/theme.css`: var olan bir siteninkini kopyalayıp değerleri değiştirin. İçindeki `@import '../../css/app.css';` satırı gereklidir.
3. `deploy/installations.json` içine kurulumu ekleyin.
4. `SITE_KEY=yeni-site npm run build` ile deneyin, `main` dalına alın, etiketleyin ve paketi üretin.

`site.json` ve `theme.css` yalnızca başlangıç değerleridir. Tasarım, renk, kurum adı, logo, iletişim ve diğer bütün ayarlar kurulumdan sonra panelden değiştirilir; bunlar için depoya dönülmez.

### 2. Kurulum yolunu seçin

| | Tarayıcıdan | SSH ile |
| --- | --- | --- |
| Paket | `-web.zip` | `.tar.gz` |
| Gereken | Hosting panelinin dosya yöneticisi | SSH ve sembolik bağlantı |
| Sürüm yükleme | Zip'i üzerine açma, tarayıcıda onay | Tek komut |
| Yedek | Hosting panelinden, elle; içerik için [panelden](yedekler.md) | Her yüklemede kendiliğinden |
| Geri dönüş | Eski zip'i üzerine açma | Tek komut |

### SSH'sız kurulum

1. Hosting panelinde PHP 8.4'ü seçin, SSL'i açın, siteye ait **boş** bir veritabanı ve kullanıcı oluşturun.
2. `-web.zip` dosyasını alan adının dizinine (`public_html` dizininin bir üstü) yükleyip açın. Yanında `uygulama` dizini oluşur. Alan adının kökü başka adlıysa (Plesk'te `httpdocs`) kökü hosting panelinden `public_html` yapın veya `public_html` içeriğini o dizine taşıyın. `uygulama` dizinini web kökünün içine taşımayın. Panele göre adımlar: [cPanel](hosting.md#cpanel), [Plesk](hosting.md#plesk).
3. `uygulama/.env.example` dosyasını `.env` adıyla kopyalayıp yalnızca `DB_DATABASE`, `DB_USERNAME` ve `DB_PASSWORD` alanlarını doldurun. Boşluk veya `#` içeren parolayı çift tırnağa alın.
4. Sitenin adresini açın. Kurulum ekranı önce sunucuyu denetler ve eksik varsa ne yapılacağını yazar; sonra site adını, yönetici hesabını ve veritabanı parolasını sorar.

Tabloları, ayarları, iletişim formunu ve yönetici hesabını ekran oluşturur; `APP_KEY` ve `APP_URL` değerlerini `.env` dosyasına kendisi yazar. Veritabanı parolası, sayfayı ilk açanın değil sunucunun sahibinin kurmasını sağlar; saklanmaz ve beş yanlış denemeden sonra on dakika beklenir. Kurulum bitince ekran kalkar ve bir daha açılmaz.

Kurulum yarıda kalırsa aynı formu yeniden gönderin; tamamlanan adımlar atlanır. İçinde başka uygulamanın tabloları olan veritabanına kurulmaz.

Yeni sürüm yüklemek için: hosting panelinden veritabanını ve `public_html/storage` dizinini yedekleyin, yeni `-web.zip` dosyasını aynı yere, üzerine yazarak açın ve siteyi açın. Veritabanı değişikliği varsa ekran veritabanı parolasıyla onay ister; onaya kadar site ziyaretçiye kapalıdır. `.env`, medya, panel ayarları ve hosting panelinin `.htaccess` dosyası pakette olmadığı için değişmez.

### SSH ile kurulum

Hosting panelinde siteye ait boş bir veritabanı ve yalnızca ona yetkili bir kullanıcı açın. Paketi ve `.sha256` dosyasını web köküne değil, hesabın ana dizinine yükleyin.

```bash
export PHP=/opt/plesk/php/8.4/bin/php      # betik bulamazsa; bilinen cPanel, Plesk ve CloudLinux yollarına kendisi bakar
tar -xzOf yeni-site-v1.0.0.tar.gz yeni-site-v1.0.0/bin/site > site && chmod +x site
./site init ~/kurulum yeni-site-v1.0.0.tar.gz
```

`init`, `~/kurulum/shared/.env` dosyasını oluşturur ve bu kuruluma özgü `APP_KEY` üretir. Dosyayı açıp `APP_NAME`, `APP_URL`, `DB_*`, `CONTACT_RECIPIENT` ve `MAIL_*` değerlerini doldurun. `APP_NAME` ile `CONTACT_RECIPIENT` yalnızca ilk kurulumda okunur. Panelde e-posta servisi seçilirse `MAIL_*` yerine o kullanılır ([eposta.md](eposta.md)). `APP_KEY` değerini bir parola yöneticisinde de saklayın.

İlk sürümü yükleyin:

```bash
./site release ~/kurulum yeni-site-v1.0.0.tar.gz
```

Alan adının kökünü `~/kurulum/current/public` yapın ve siteyi açın; kurulum ekranı yönetici hesabını sorar. Terminalden açmak isterseniz: `cd ~/kurulum/current && $PHP artisan site:admin`. Sonra [doğrulama](#doğrulama) adımlarını uygulayın ve `deploy/installations.json` içine sürümü yazın.

### 3. Siteyi panelden hazırlayın

Boş site açıldığında ana sayfa 404 verir. Panelin açılış sayfası eksikleri gösterir. Sıra:

1. Genel ayarlar: ad, temel adres, logo, simge, iletişim.
2. Görünüm: tasarım, renk, yazı tipi.
3. İçerik ve menüler: "Sayfa düzeni" alanı "Ana sayfa" olan bir sayfa yayımlayın, menüleri doldurun.
4. Kullanıcılar ve geçmiş > E-posta gönderimi: servisi ve göndericiyi girin, deneme iletisi gönderin. Formlar: alıcıyı yazın.
5. Site araçları > Çerez tercihleri: politikayı, kategorileri ve envanteri **bu müşteri için** gözden geçirin. İzin isteyen servis; bildirim açılmadan, politika sayfası seçilmeden ve gözden geçirme işaretlenmeden sitede yüklenmez, panel neyin eksik olduğunu yazar. Uygulama hukuki uygunluk garantisi vermez.
6. Kullanıcılar: editörleri ekleyin.

Benzer bir siteden tema ve araç ayarı taşımak için Ayar paketi kullanılabilir; ad, iletişim, servis kimliği, parola ve ziyaretçi kaydı pakete girmez.

## Sürüm yükleme

Sıra: test ortamı, pilot site, sonra seçilen siteler. Her site için ayrı paket üretilir ve komut o sitenin sunucusunda çalıştırılır.

```bash
tar -xzOf yeni-site-v1.1.0.tar.gz yeni-site-v1.1.0/bin/site > site && chmod +x site
PHP=/yol/php ./site release ~/kurulum yeni-site-v1.1.0.tar.gz
```

Betik sırayla şunları yapar:

1. Özet dosyasını ve paketin `SITE_KEY` ile eşleştiğini doğrular. Eşleşmezse hiçbir şey değişmez.
2. Siteyi bakım moduna alır, veritabanını ve medyayı yedekler. Yedek alınamazsa durur.
3. Migration'ları yalnızca bu kurulumun veritabanında çalıştırır.
4. Yeni gelen ayar bölümlerini varsayılanlarıyla ekler; var olan panel ayarına dokunmaz.
5. Ayar önbelleğini hazırlar, `site:check` çalıştırır, `current` bağlantısını değiştirir ve siteyi açar.

Bir adım başarısız olursa eski sürüm açık kalır. O ana kadar çalışan migration'lar geri alınmaz.

Sunucuda `mysqldump` veya `mariadb-dump` yoksa önce hosting panelinden yedek alın, sonra `SKIP_BACKUP=elle-alindi` ile çalıştırın.

Yükleme sonrası `deploy/installations.json` içindeki `surum` değerini güncelleyip `main` dalına alın. Sunucudaki gerçek durum:

```bash
./site status ~/kurulum
```

### Doğrulama

- `./site status ~/kurulum` beklenen sürümü gösteriyor.
- Ana sayfa, bir haber, `/sitemap.xml` ve `/admin` açılıyor.
- `/.env`, `/release.json` ve `/storage/` 200 dönmüyor.
- Panelde görünüm ve menüler yükleme öncesiyle aynı.
- İletişim formundan gönderilen deneme mesajı alıcıya ulaşıyor.
- `shared/storage/logs/` içinde yeni hata yok.

## Geri alma

### Yalnızca kod

```bash
./site rollback ~/kurulum          # bir önceki sürüm
./site rollback ~/kurulum v1.0.0   # belirli bir sürüm
```

Bu komut yalnızca uygulama sürümünü geri alır. Yanlış yayımlanan bir ayar için kullanmayın; panelde o bölümün Sürümler listesinden dönün.

Veritabanı ve medya değişmez, yani yükleme sonrasında girilen içerik kaybolmaz. Bunun çalışması için migration'lar **geriye uyumlu** yazılır: yeni sütun boş bırakılabilir olur; sütun silme veya yeniden adlandırma, onu kullanan son sürüm bütün sitelerden kalktıktan sonra ayrı bir sürümde yapılır.

### Veritabanı

Yalnızca veri bozulduysa gerekir. Yedekten sonra girilen içerik kaybolacağı için canlı veritabanının üzerine yazmayın; yedeği **yeni ve boş** bir veritabanına açın:

```bash
./site backup ~/kurulum            # önce şimdiki durumu sakla
zcat ~/kurulum/backups/<yedek>/database.sql.gz | mysql -u KULLANICI -p YENI_VERITABANI
# shared/.env içinde DB_DATABASE değerini YENI_VERITABANI yapın
./site refresh ~/kurulum
```

Eski veritabanı durduğu için vazgeçmek, değeri geri yazıp `refresh` çalıştırmaktan ibarettir. Aradaki içeriği eski veritabanından elle taşıyın.

### Medya

```bash
mkdir ~/medya-yedek && tar -xzf ~/kurulum/backups/<yedek>/media.tar.gz -C ~/medya-yedek
cp -an ~/medya-yedek/public/. ~/kurulum/shared/storage/app/public/
```

`-n` var olan dosyaların üzerine yazmaz.

## Yedekler

`./site backup ~/kurulum` istenen anda yedek alır. Betik yedekleri silmez; diski izleyin ve eskileri elle kaldırın. Yedekler aynı sunucuda durduğu için düzenli olarak başka bir yere de kopyalayın. `shared/.env` yedeğe girmez.

## `.env` değişince

Ayarlar önbelleğe alındığı için dosyayı kaydetmek yetmez:

```bash
./site refresh ~/kurulum
```
