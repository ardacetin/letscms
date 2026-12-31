# Dağıtım

İki ayrı iş vardır:

- [Yeni site kurma](#yeni-site-kurma): boş hosting hesabında bir kez yapılır.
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

Çıktı `dist/letsdigital-v1.0.0.tar.gz` ve `.sha256` dosyasıdır. Betik şu durumlarda paket üretmeden durur: anahtar geçersiz veya etikette yok, site `deploy/installations.json` içinde kayıtlı değil, etiket yok veya `main` dalında değil, derleme başka siteye ait, pakette başka sitenin dosyası var.

Pakette Git geçmişi, testler, belgeler, `.env` ve diğer sitelerin dosyaları bulunmaz.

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

Alan adının kökü `<kök>/current/public` olmalıdır. Ayrıntı: [hosting.md](hosting.md).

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

### 2. Sunucuyu hazırlayın

Hosting panelinde siteye ait boş bir veritabanı ve yalnızca ona yetkili bir kullanıcı açın. Paketi ve `.sha256` dosyasını web köküne değil, hesabın ana dizinine yükleyin.

```bash
export PHP=/opt/plesk/php/8.4/bin/php      # hosting'e göre değişir
tar -xzOf yeni-site-v1.0.0.tar.gz yeni-site-v1.0.0/bin/site > site && chmod +x site
./site init ~/kurulum yeni-site-v1.0.0.tar.gz
```

`init`, `~/kurulum/shared/.env` dosyasını oluşturur ve bu kuruluma özgü `APP_KEY` üretir. Dosyayı açıp `APP_NAME`, `APP_URL`, `DB_*`, `CONTACT_RECIPIENT` ve `MAIL_*` değerlerini doldurun. `APP_NAME` ile `CONTACT_RECIPIENT` yalnızca ilk kurulumda okunur. Panelde SMTP hesabı tanımlanırsa `MAIL_*` yerine o kullanılır. `APP_KEY` değerini bir parola yöneticisinde de saklayın.

### 3. İlk sürümü yükleyin

```bash
./site release ~/kurulum yeni-site-v1.0.0.tar.gz
cd ~/kurulum/current && $PHP artisan site:admin
```

Alan adının kökünü `~/kurulum/current/public` yapın, [doğrulama](#doğrulama) adımlarını uygulayın ve `deploy/installations.json` içine sürümü yazın.

### 4. Siteyi panelden hazırlayın

Boş site açıldığında ana sayfa 404 verir. Panelin açılış sayfası eksikleri gösterir. Sıra:

1. Genel ayarlar: ad, temel adres, logo, simge, iletişim.
2. Görünüm: tasarım, renk, yazı tipi.
3. İçerik ve menüler: "Sayfa düzeni" alanı "Ana sayfa" olan bir sayfa yayımlayın, menüleri doldurun.
4. Formlar ve e-posta: alıcıyı ve göndericiyi girin, deneme iletisi gönderin.
5. Gizlilik ve çerezler: politikayı, kategorileri ve envanteri **bu müşteri için** gözden geçirin. İzin isteyen servisler gözden geçirme işaretlenmeden yayımlanamaz. Uygulama hukuki uygunluk garantisi vermez.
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

Sunucuda `mysqldump` yoksa önce hosting panelinden yedek alın, sonra `SKIP_BACKUP=elle-alindi` ile çalıştırın.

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
