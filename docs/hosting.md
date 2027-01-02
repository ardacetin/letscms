# Hosting ayarları

Hosting belgeleri 31 Aralık 2026'da okundu; tarayıcıdan kurulum 1 Ocak 2027'de gerçek bir Hostinger Cloud planında denendi. **Gerçek bir cPanel veya Plesk hesabında denenmedi**; orada ilk kurulumu pilot hesapta yapın.

cPanel ve Plesk'in sunucu düzeni yerelde taklit edildi (2 Ocak 2027). Kurulum, panelden kaydetme ve silme, görsel yükleme ve güncelleme üç düzende de çalıştı:

| Düzen | Koşullar |
| --- | --- |
| cPanel | Apache, `.htaccess` ile seçilen CGI PHP, 2M yükleme ve 128M bellek sınırı, ModSecurity açık |
| Plesk, "served by Apache" | nginx arkasında Apache ve PHP-FPM, `open_basedir`, kısıtlı `AllowOverride`, `httpdocs` |
| Plesk, "served by nginx" | nginx ve PHP-FPM, [nginx-plesk.conf](nginx-plesk.conf) |

## Gerekenler

- PHP 8.4, hem web hem komut satırı için
- PHP eklentileri: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `simplexml`, `tokenizer`; görseller için `gd` (WebP ve JPEG destekli) veya `imagick`, ayrıca `exif`. Panelden yedek için `zip`. Testlerde `intl` de açıktı.
- PHP sınırları: `upload_max_filesize` ve `post_max_size` 64M, `memory_limit` 256M. Daha düşükse panelin Özet ekranı uyarır
- MySQL 8.0 veya 8.4; MariaDB 10.6 veya 11.8. Otomatik testler bu dört sürümde çalışır
- Sunucudan sürüm yönetimi (`bin/site`) kullanılacaksa: SSH, `bash`, `tar`, `gzip`, `sha256sum`, `mysqldump` ve sembolik bağlantı izni. [Tarayıcıdan kurulum](dagitim.md#sshsız-kurulum) bunların hiçbirini istemez.

Sunucuda Node.js, Redis, Docker ve kuyruk işçisi gerekmez. **Cron gerekmez:** ileri tarihli yayınlar istek anında tarihe bakılarak açılır.

## İzinler

Dosyalar hosting kullanıcısına ait olmalı ve PHP aynı kullanıcıyla çalışmalıdır. Yazılabilir olması gerekenler `shared/storage` ve çalışan sürümün `bootstrap/cache` dizinidir. `777` kullanmayın. Betik `.env` dosyasını `600`, `backups` dizinini `700` yapar.

Depolama bağlantısını (`public/storage`) betik kurar; `php artisan storage:link` yalnızca yerelde gerekir.

## Web kökündeki .htaccess

cPanel ve Plesk; PHP sürümünü, PHP ayarlarını, yönlendirmeleri ve parola korumasını bu dosyaya yazabilir. Paket bu yüzden `.htaccess` taşımaz. Uygulama ilk istekte kendi kurallarını `# BEGIN Uygulama` ve `# END Uygulama` satırları arasına ekler, yeni sürümde yalnızca o bölümü yeniler. Kendi kurallarınızı bölümün dışına yazın.

## Güvenlik duvarı (ModSecurity)

- Yaygın kural seti (OWASP CRS) `PUT`, `PATCH` ve `DELETE` isteklerini 403 ile keser. Panel bu yüzden hepsini `POST` olarak gönderir. API'de aynı yol için: [api.md](api.md#güvenlik-duvarı).
- Duvar kimi metinleri saldırı sanabilir. Denemede Rusça metin içeren çerez ayarları 941310 numaralı kurala takıldı. Panel bu durumda "Sunucunun güvenlik duvarı bu isteği engelledi" yazar.
- Çözüm: sağlayıcıdan takılan kuralı `/admin` için kapatmasını isteyin. Kendiniz yapacaksanız Plesk'te **Web Application Firewall** altında kuralın numarasını kapalılar listesine ekleyin; cPanel'de **ModSecurity** alan adı için yalnızca bütünüyle kapatılabilir.

## cPanel

1. Alan adını ekleyin ve **kök dizini kendi dizini olsun**: `/home/KULLANICI/ornek.org/public_html`. `uygulama` dizini kökün yanına açılır; kök doğrudan `public_html` altındaysa (`public_html/ornek.org`) uygulama ana sitenin içinde kalır, iki site aynı üst dizini paylaşırsa dosyaları çakışır. Kök, **Domains > Manage** ekranından değiştirilir. Hesabın ana alan adında kök `/home/KULLANICI/public_html` olarak kalabilir.
2. **MultiPHP Manager**'da alan adına PHP 8.4'ü seçin. Varsayılan sürüm eskiyse site "PHP 8.4 ister" yazar.
3. **MultiPHP INI Editor**'de `upload_max_filesize` ve `post_max_size` değerlerini 64M, `memory_limit` değerini 256M yapın. Varsayılan 2M fotoğraf yüklemeye yetmez.
4. Veritabanını **MySQL Databases** ile oluşturun. Ad ve kullanıcı hesap adıyla başlar (`hesap_site`); `.env` dosyasına tamamını yazın.
5. **File Manager > Settings > Show Hidden Files** seçeneğini açın; `.env.example` ancak öyle görünür.
6. [Tarayıcıdan kurun](dagitim.md#sshsız-kurulum). Hostingin koyduğu `index.html` varsa silin.

SSH ile kurulumda PHP yolu `/opt/cpanel/ea-php84/root/usr/bin/php`'dir; betik kendisi bulur. Yeni sürüme geçerken cPanel'in `.htaccess`, `.user.ini` ve `php.ini` ayarlarını da taşır.

Kimi sunucu dışarıya SMTP bağlantısını kapatır (**SMTP Restrictions**). E-posta gitmiyorsa aynı sunucudaki posta hesabını veya Resend gibi HTTPS ile çalışan bir servisi seçin.

## Plesk

1. PHP 8.4'ü **FPM application served by Apache** olarak seçin. "Served by nginx" seçilirse `.htaccess` okunmaz; [nginx-plesk.conf](nginx-plesk.conf) içeriğini **Apache & nginx Settings > Additional nginx directives** alanına yapıştırın. Alan görünmüyorsa sağlayıcı ekler.
2. Tarayıcıdan kurulum: **Hosting Settings > Document root** alanını `public_html` yapın ya da paketteki `public_html` içeriğini `httpdocs` dizinine taşıyın; uygulama ikisini de bulur. Hostingin koyduğu `index.html` dosyasını silin. Yeni sürümde de aynı yolu izleyin.
3. SSH ile kurulum: kökü kurulumun `current/public` dizinine yönlendirin. ([belge kökü](https://docs.plesk.com/en-US/obsidian/administrator-guide/website-management/laravel-toolkit.80010/))
4. `uygulama` web kökünün yanında durur. `open_basedir` değeri `{WEBSPACEROOT}` ile başlamalıdır; `{DOCROOT}` ise site açılmaz ve ekran nedenini yazar. ([open_basedir](https://docs.plesk.com/en-US/obsidian/administrator-guide/web-hosting/php-management/customizing-php-parameters.79190/))
5. Aynı abonelikte ikinci site varsa kökünü kendi dizinine alın (`ornek.org/public_html`); iki site aynı `uygulama` dizinini paylaşamaz.
6. **SSH access** varsayılan olarak kapalıdır; açtırın. Chroot'lu kabukta PHP yolu görünmeyebilir. Komut satırı PHP'si `/opt/plesk/php/8.4/bin/php`'dir, betik kendisi bulur. ([kaynak](https://docs.plesk.com/en-US/obsidian/administrator-guide/web-hosting/php-management/running-php-scripts-from-the-command-line.76345/))
7. Plesk sembolik bağlantıları sahip eşleşmesiyle sınırlar. Betiğin kurduğu bağlantılar aynı kullanıcıya aittir ve `.htaccess` `FollowSymLinks` kullanmaz.

"Smart static files processing" açıkken görsel ve stil dosyalarını nginx verir; `.htaccess` içindeki önbellek süresi bu dosyalara uygulanmaz. Site çalışır, yalnızca tarayıcı dosyayı daha sık sorar.

## Hostinger

**Web ve Cloud planlarında alan adının kökü değiştirilemez** ([kaynak](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/)). Seçenekler:

1. **Önerilen:** `-web.zip` paketini alan adının dizinine açın ve [tarayıcıdan kurun](dagitim.md#sshsız-kurulum). Paketteki `public_html` alan adının köküne denk gelir, uygulamanın kalanı ve `.env` yanındaki `uygulama` dizininde, web'den erişilemeyen yerde durur. Yerelde Apache ile ve gerçek bir Hostinger Cloud planında denendi.
2. Sürüm geçmişi ve komutla geri dönüş istiyorsanız kurulumu `public_html` dışında tutup boş `public_html` dizinini bağlantıyla değiştirin. Hostinger'ın bunu desteklediğine dair bir belge bulamadım; önce boş bir deneme alan adında bakın.
   ```bash
   cd ~/domains/ALAN_ADI
   mv public_html public_html.eski
   ln -s ~/kurulum/current/public public_html
   ```

Hostinger'ın kendi Laravel anlatımı bütün projeyi `public_html` içine koyup `.htaccess` ile `public/` dizinine yönlendirir. Bunu **kullanmayın**: `.htaccess` devre dışı kalırsa `.env` ve yedekler açığa çıkar.

Diğer kısıtlar:

- Yeni site PHP 8.3 ile açılır; kurulumdan önce 8.4'ü seçin.
- Ücretsiz `hostingersite.com` adresinde `/robots.txt` dosyasını uygulama değil Hostinger üretir ve Googlebot'u engeller. Gerçek alan adına geçince uygulamanınki görünür mü, bakın.
- CDN, `.jpg`, `.jpeg` ve `.png` ile biten adreslerin sorgu kısmını siler. Görsel adresleri bu yüzden `/img/foto.jpg/gorsel?…` biçimindedir; adresi yeniden uzantıyla bitirmeyin.
- SSH Single planda yoktur, Premium ve üzeri gerekir. ([kaynak](https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/))
- Komut satırındaki `php` panelde seçilen sürümden farklı olabilir. `PHP=/opt/alt/php84/usr/bin/php ./site ...` kullanın. ([kaynak](https://www.hostinger.com/support/5792082-how-to-solve-common-composer-issues-at-hostinger/))
- Veritabanı MySQL değil **MariaDB**'dir. ([kaynak](https://www.hostinger.com/support/1583226-which-database-management-system-is-used-at-hostinger/)) Denenen sunucuda 12.3.4'tü. Sürümü `site:check` çıktısında görünür; 11.8'den eskiyse önce testleri o sürümde çalıştırın.
- `exec`, `proc_open`, `symlink` gibi PHP işlevleri kapalı olabilir. Betik bunlar kapalıyken de çalışır (yerelde denendi).

## Bilinmesi gerekenler

- **HTTPS ve www:** Yönlendirmeyi hosting panelinden açın. `APP_URL` ve paneldeki temel adres, kullanılan tam adres olmalıdır.
- **Sürüm geçişi:** `public/index.php` çalışan sürümü her istekte yeniden bulur, PHP'yi yeniden başlatmak gerekmez. Eski sayfa görünmeye devam ederse PHP-FPM'i hosting panelinden bir kez yeniden başlatın.
- **Cloudflare gibi bir vekil:** Uygulama vekil başlıklarına güvenmez, çünkü yanlış ayar IP sınırını aşmayı kolaylaştırır. Vekil arkasında form sınırı ziyaretçileri aynı IP sayabilir. Gerekirse Laravel'in `trustProxies` ayarını yalnızca vekilin IP aralığıyla ekleyin.
