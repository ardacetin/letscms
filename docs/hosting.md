# Hosting ayarları

Hosting belgeleri 31 Aralık 2026'da okundu; ayarlar gerçek bir Hostinger veya Plesk hesabında **denenmedi**. İlk kurulumu pilot hesapta yapın.

Apache + PHP-FPM ve nginx + PHP-FPM ile yerelde iki ayrı kurulum denendi.

## Gerekenler

- PHP 8.4, hem web hem komut satırı için
- PHP eklentileri: `ctype`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `simplexml`, `tokenizer`; görseller için `gd` (WebP ve JPEG destekli) veya `imagick`, ayrıca `exif`. Testlerde `intl` de açıktı.
- PHP sınırları: `upload_max_filesize` ve `post_max_size` en az 20M, `memory_limit` 256M
- MySQL 8 (MariaDB 11.8'de otomatik testler geçiyor)
- SSH, `bash`, `tar`, `gzip`, `sha256sum`, `mysqldump`
- Sembolik bağlantı izni

Sunucuda Node.js, Redis, Docker ve kuyruk işçisi gerekmez. **Cron gerekmez:** ileri tarihli yayınlar istek anında tarihe bakılarak açılır.

## İzinler

Dosyalar hosting kullanıcısına ait olmalı ve PHP aynı kullanıcıyla çalışmalıdır. Yazılabilir olması gerekenler `shared/storage` ve çalışan sürümün `bootstrap/cache` dizinidir. `777` kullanmayın. Betik `.env` dosyasını `600`, `backups` dizinini `700` yapar.

Depolama bağlantısını (`public/storage`) betik kurar; `php artisan storage:link` yalnızca yerelde gerekir.

## Plesk

1. **Hosting Settings > Document root** alanını kurulumun `current/public` dizinine yönlendirin. Kurulumu aboneliğin içinde tutun; varsayılan `open_basedir` abonelik kökünü kapsar. ([belge kökü](https://docs.plesk.com/en-US/obsidian/administrator-guide/website-management/laravel-toolkit.80010/), [open_basedir](https://docs.plesk.com/en-US/obsidian/administrator-guide/web-hosting/php-management/customizing-php-parameters.79190/))
2. PHP 8.4'ü **FPM application served by Apache** olarak seçin. "Served by nginx" seçilirse `.htaccess` okunmaz; [nginx-ornek.conf](nginx-ornek.conf) içindeki kuralları hosting sağlayıcısının eklemesi gerekir.
3. **SSH access** varsayılan olarak kapalıdır; açtırın. Chroot'lu kabukta PHP yolu görünmeyebilir.
4. Komut satırı PHP'si: `/opt/plesk/php/8.4/bin/php` ([kaynak](https://docs.plesk.com/en-US/obsidian/administrator-guide/web-hosting/php-management/running-php-scripts-from-the-command-line.76345/))
5. Plesk sembolik bağlantıları sahip eşleşmesiyle sınırlar. Betiğin kurduğu bağlantılar aynı kullanıcıya aittir ve `.htaccess` `FollowSymLinks` kullanmaz.

## Hostinger

**Web ve Cloud planlarında alan adının kökü değiştirilemez** ([kaynak](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/)). Seçenekler:

1. **Denenmesi gereken yol:** Kurulumu `public_html` dışında tutup boş `public_html` dizinini bağlantıyla değiştirin. Hostinger'ın bunu desteklediğine dair bir belge bulamadım; önce boş bir deneme alan adında bakın.
   ```bash
   cd ~/domains/ALAN_ADI
   mv public_html public_html.eski
   ln -s ~/kurulum/current/public public_html
   ```
2. Çalışmazsa Hostinger VPS veya belge kökü değiştirilebilen bir hosting (ör. Plesk) kullanın.

Hostinger'ın kendi Laravel anlatımı bütün projeyi `public_html` içine koyup `.htaccess` ile `public/` dizinine yönlendirir. Bunu **kullanmayın**: `.htaccess` devre dışı kalırsa `.env` ve yedekler açığa çıkar.

Diğer kısıtlar:

- SSH Single planda yoktur, Premium ve üzeri gerekir. ([kaynak](https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/))
- Komut satırındaki `php` panelde seçilen sürümden farklı olabilir. `PHP=/opt/alt/php84/usr/bin/php ./site ...` kullanın. ([kaynak](https://www.hostinger.com/support/5792082-how-to-solve-common-composer-issues-at-hostinger/))
- Veritabanı MySQL değil **MariaDB**'dir. ([kaynak](https://www.hostinger.com/support/1583226-which-database-management-system-is-used-at-hostinger/)) Sürümü `site:check` çıktısında görünür; 11.8'den eskiyse önce testleri o sürümde çalıştırın.
- `exec`, `proc_open`, `symlink` gibi PHP işlevleri kapalı olabilir. Betik bunlar kapalıyken de çalışır (yerelde denendi).

## Bilinmesi gerekenler

- **HTTPS ve www:** Yönlendirmeyi hosting panelinden açın. `APP_URL` ve paneldeki temel adres, kullanılan tam adres olmalıdır.
- **Sürüm geçişi:** `public/index.php` çalışan sürümü her istekte yeniden bulur, PHP'yi yeniden başlatmak gerekmez. Bu davranış v0.3.5 ile geldi; daha eski bir sürümden ilk geçişte eski sayfa görünürse PHP-FPM'i hosting panelinden bir kez yeniden başlatın.
- **Cloudflare gibi bir vekil:** Uygulama vekil başlıklarına güvenmez, çünkü yanlış ayar IP sınırını aşmayı kolaylaştırır. Vekil arkasında form sınırı ziyaretçileri aynı IP sayabilir. Gerekirse Laravel'in `trustProxies` ayarını yalnızca vekilin IP aralığıyla ekleyin.
