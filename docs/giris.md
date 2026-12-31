# İki aşamalı giriş

Girişte paroladan sonra telefondaki uygulamanın ürettiği altı haneli kod sorulur. Uygulama olarak Google Authenticator, Microsoft Authenticator, 1Password veya Apple Parolalar kullanılabilir. SMS yoktur; dış servise istek gitmez.

## Kullanıcı

1. **Özet > Hesabınız > İki aşamalı giriş** ekranını açın, kareyi uygulamayla okutun.
2. Uygulamanın gösterdiği kodu ve panel parolanızı yazın.
3. Çıkan sekiz yedek kodu saklayın; bir daha gösterilmez. Her biri bir kez kullanılır.

Aynı ekrandan yeni yedek kod oluşturulur veya koruma kapatılır; ikisi de kod ister. Telefon değiştirirken önce kapatıp yeni telefonla yeniden kurun.

## Yönetici

- **Kullanıcılar ve geçmiş > Giriş güvenliği:** kimse, yöneticiler veya herkes için zorunlu. Yayımlanınca geçerli olur. Kurmamış kullanıcı, kurana kadar başka ekran açamaz.
- **Kullanıcılar ve geçmiş > İki aşamalı giriş:** kimin kurduğu ve telefonunu kaybeden kullanıcı için **Sıfırla**. Süper yöneticininkini yalnızca başka bir süper yönetici sıfırlar.
- Açma, kapatma ve sıfırlama Geçmiş ekranında görünür.

Son yönetici telefonunu ve yedek kodlarını kaybederse sunucuda `php artisan site:reset-2fa <e-posta>` çalıştırın. Terminal yoksa phpMyAdmin'de `two_factor_logins` tablosundan o kullanıcının satırını silin.

## Bilinmesi gerekenler

- 15 dakikada beş yanlış denemeden sonra beklenir. Bir kod iki kez kullanılamaz.
- Parola sıfırlama bağlantısıyla girişte de kod sorulur.
- Kod sunucunun saatine bağlıdır; saat bir dakikadan fazla kayarsa doğru kod da reddedilir.
- Anahtar şifreli, yedek kodlar özet olarak saklanır. `APP_KEY` değişirse herkesin girişi sıfırlanıp yeniden kurulmalıdır.
- API ve MCP anahtarları kod istemez; kendi izinleriyle çalışır.
