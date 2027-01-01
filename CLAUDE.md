# Proje kuralları

Bütün müşteri sitelerinin ortak Laravel + Twill uygulaması. Öncelik: üç yıl sonra da az eforla bakım. Bu bir CMS ürünü değildir. Belgeler, panel metinleri ve commit mesajları Türkçedir.

## Tek depo, bağımsız kurulumlar

- Bütün siteler aynı `main` dalından çıkan etiketleri kullanır. Yeni müşteri için depo kopyalama, fork açma veya kalıcı müşteri dalı oluşturma. Özellik dalları kısa ömürlüdür.
- Ayrı depo yalnızca istisnai durumda (ör. sözleşmeyle zorunlu kaynak kodu ayrımı), gerekçe açıklanıp onay alındıktan sonra değerlendirilir.
- Bir kurulum tek siteye hizmet verir. Alan adına göre müşteri seçme. `SITE_KEY`, `.env` içinden `config('site.key')` ile okunur; `env()` yalnızca `config/` içinde kullanılır.
- Tanımsız veya geçersiz anahtarda dur. Başka bir temaya geçme.
- Ortak görünümler `resources/views/`, siteye özel dosyalar `resources/sites/<anahtar>/` altındadır. Ortak koda müşteri adına göre koşul, müşteri adı, alan adı veya iletişim bilgisi yazma. Kurum adı, logo ve iletişim bilgileri panelden yönetilir.
- Dağıtım paketi yalnızca ortak kodu ve hedef sitenin dosyalarını içerir. Diğer sitelerin dosyaları ve Git geçmişi müşteri sunucusuna gitmez. Müşteriye depo erişimi verme.
- Her kurulumun `APP_KEY`, veritabanı ve kullanıcısı, medyası, oturumu, önbelleği, günlüğü, yedeği ve erişim bilgileri ayrıdır; Git'e girmez ve sürüm yüklenirken korunur.

## Bütün site ayarları panelde

Bir özellik ancak yetkili yönetici onu Twill'de bulup değiştirebiliyor, önizleyebiliyor ve yayımlayabiliyorsa tamamlanmıştır. Bu kural sonradan eklenen her özellik için de geçerlidir. Yalnızca koddan, dosyadan veya terminalden değişen site ayarı eksik iştir.

- Site ayarları `app/Settings/Sections/` altındaki bir bölümde tanımlanır ve veritabanında durur. Taslak, önizleme, yayın, sürüm, geçmiş ve yetki bu altyapıdan gelir; ikinci bir ayar yolu açma.
- `site.json` ve `theme.css` yalnızca ilk kurulumun varsayılanlarıdır. Güncelleme müşterinin panel seçimini ezmez.
- Türkçe etiket, gerektiğinde yardım metni ve varsayılana dönüş bulunur. Eşzamanlı kayıt sessizce ezilmez.
- Yetki sunucuda denetlenir. Editör varsayılan olarak yalnızca içerik ve medyaya erişir. Paneli yönetebilen son hesap kilitlenemez.
- Servis parolaları şifreli saklanır, maskeli gösterilir; günlüğe, geçmişe, önizlemeye ve ayar paketine yazılmaz.
- Önizleme e-posta, ölçüm veya dış servis çağrısı başlatmaz.
- Panelde serbest PHP, SQL, JavaScript, CSS veya takip kodu alanı açma.
- Yeni araç kapalı başlar, kapalıyken dosya yüklemez, kapatılınca ayarını korur. Çerez bildirimini, mobil menüyü ve form düğmelerini örtmez.
- İzin isteyen servis, ziyaretçi o kategoriye izin vermeden istek, çerez, iframe veya ön bağlantı üretmez. İzleme servisi zorunlu kategoriye konamaz. Hiçbir panel işlemi ziyaretçi adına izin üretmez.

Yeni veya değişen özellik için testler:

1. Panelden değiştir; taslak sitede görünmesin, önizlemede görünsün, yayımlanınca sitede görünsün, geri alınınca eski hâline dönsün.
2. Yetkisiz kullanıcı adresi doğrudan yazarak da, isteği doğrudan göndererek de reddedilsin.
3. Hassas değer günlükte, geçmişte, önizlemede ve ayar paketinde bulunmasın.
4. Sitenin ayarı başka kurulumu etkilemesin; sürüm yükseltme ayarı değiştirmesin.
5. İzin isteyen servislerde karar öncesi, kapatma, ret, kısmi izin, tam izin, geri alma, süre sonu ve servisi kapatma denensin. Gerçek üçüncü tarafa istek gönderme, yakala.
6. Klavye, %200 metin, 320 piksel ve araç açık/kapalı durumları tarayıcıda denensin.
7. README'deki özellik tablosuna panel yolu, yetki, varsayılan ve sonuç yazılsın. Çalıştırılmayan test geçti sayılmaz.

## Teknik sınırlar

- PHP 8.4, Laravel 13, Twill 3.x, MySQL 8. Sunucuda Node.js, Redis, Docker, kuyruk işçisi veya cron gerektirme.
- `vendor/` altını değiştirme, Twill'i çatallama. Önce Twill'in hazır özelliğini kullan. Özel Vue bileşeni gerekçe ister.
- `twill:install` komutunu yeniden çalıştırma.
- Çekirdek paket, eklenti sistemi, tema mağazası veya merkezi yönetim paneli geliştirme.
- Migration'lar geriye uyumlu olmalı; kod geri alınınca eski sürüm aynı veritabanıyla çalışmalı.
- Tasarım kütüphanesinin tek kayıt listesi `config/designs.php` dosyasıdır. Kullanımdaki kimliği silme veya düzenini değiştirme; kapsamlı yeniliği yeni kimlikle ekle.
- Kütüphane `resources/library/` altındadır ve canlı panelde de çalışır. `tasarim-kutuphanesi/` yalnızca geliştirme ortamının kurgusal kimlikleridir; pakete girmez, ortak kod onsuz çalışır.
- Renk, yazı tipi ve boşluk tema değişkenlerinden gelir. Yönetici bunları panelde doğrulanmış alanlarla değiştirir; serbest stil alanı açma.
- Form yanıtları yalnızca `App\Forms\Entries` ile, şifreli ve süreli saklanır; süresiz saklamayı yalnızca yönetici panelden seçer. Yanıtı başka tabloya, günlüğe, geçmişe, yedeğe, bildirime veya API'ye yazma. `MAIL_MAILER=log` kullanma.

## Güvenlik ve dağıtım

- Gizli değer, gerçek müşteri verisi veya örnek parola ekleme.
- Canlıya otomatik dağıtım kurma. Sıra: test, pilot site, seçilen siteler.
- Var olan veritabanını sıfırlama. Testler yalnızca adı `_test` ile biten veritabanında çalışır.

## Değişiklikten sonra

```bash
composer test
composer lint
SITE_KEY=letsdigital npm run build
SITE_KEY=kuzey-atolye npm run build
```

Sonra her güncellemeyi GitHub'a gönder ve `main` dalına birleştir; iş yerelde veya açık dalda bırakılmaz:

1. Kısa ömürlü dalda commit at, gönder, çekme isteği aç.
2. Yukarıdaki dört komut ve CI geçince birleştir. CI kod dışı bir nedenle çalışmıyorsa (ör. GitHub faturası) yerel sonuçları çekme isteğine yaz ve birleştir. Başarısız testle birleştirme.
3. `main` ile birleştirmek canlıya dağıtım değildir; etiket ve sürüm yükleme ayrıca yapılır.

Ayrıntılar: `README.md`, `docs/`.
