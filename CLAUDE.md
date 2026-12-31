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

## Teknik sınırlar

- PHP 8.4, Laravel 13, Twill 3.x, MySQL 8. Sunucuda Node.js, Redis, Docker, kuyruk işçisi veya cron gerektirme.
- `vendor/` altını değiştirme, Twill'i çatallama. Önce Twill'in hazır özelliğini kullan. Özel Vue bileşeni gerekçe ister.
- `twill:install` komutunu yeniden çalıştırma.
- Çekirdek paket, eklenti sistemi, tema mağazası veya merkezi yönetim paneli geliştirme.
- Migration'lar geriye uyumlu olmalı; kod geri alınınca eski sürüm aynı veritabanıyla çalışmalı.
- Tasarım kütüphanesinin tek kayıt listesi `config/designs.php` dosyasıdır. Kullanımdaki kimliği silme veya düzenini değiştirme; kapsamlı yeniliği yeni kimlikle ekle.
- `tasarim-kutuphanesi/` yalnızca yereldir; ortak kod ona bağımlı olamaz.
- Renk, yazı tipi ve boşluk temadan gelir; editöre serbest stil alanı açma.
- Form mesajının gövdesini saklama veya loglama. `MAIL_MAILER=log` kullanma.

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

Ayrıntılar: `README.md`, `docs/`.
