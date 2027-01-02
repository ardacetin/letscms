# E-posta gönderimi

Panel yolu: **Kullanıcılar ve geçmiş > E-posta gönderimi**. Yalnızca yönetici değiştirir; parola sıfırlama iletileri de buradan geçtiği için bu yetki devredilmez. Seçilen servis, form bildirimlerini ve panelin parola sıfırlama iletilerini gönderir. Her kurulum kendi servisini seçer.

| Servis | Panelde istenen | Serviste yapılacak |
| --- | --- | --- |
| Sunucunun kendi ayarı | Yok | `.env` içindeki `MAIL_*` değerleri kullanılır |
| SMTP | Sunucu, port, şifreleme, kullanıcı adı, parola | E-posta sağlayıcısının SMTP bilgileri |
| Resend | API anahtarı (`re_`) | Alan adını doğrulayın; anahtarı "Sending access" ile açın |
| Amazon SES | Bölge, erişim anahtarı kimliği, gizli erişim anahtarı | Alan adını o bölgede doğrulayın, hesabı deneme kısıtından (sandbox) çıkarın; anahtarın sahibi IAM kullanıcısına yalnızca `ses:SendEmail` ve `ses:SendRawEmail` izni verin |
| Unosend | API anahtarı (`un_`) | Alan adını doğrulayın |

1. Servisi, bilgilerini ve gönderici adresini yazıp kaydedin. Gönderici adresi, serviste doğrulanan alan adından olmalıdır.
2. Yayına hazırlayıp yayımlayın. Eksik bilgi varsa yayın durur.
3. "Deneme e-postası gönder" düğmesiyle kendinize bir ileti gönderin.

## Bilinmesi gerekenler

- Canlı olmayan kurulum (`APP_ENV` değeri `production` değilse) seçilen servis ne olursa olsun gerçek e-posta göndermez.
- Anahtar ve parolalar `APP_KEY` ile şifrelenir; panelde, geçmişte, günlükte ve ayar paketinde görünmez.
- Servis değiştirilince eski servisin bilgileri silinmez; "Kayıtlı değeri sil" düğmesi ayrıca vardır.
- Servis iletiyi reddederse ziyaretçi, formun "gönderilemedi" iletisini görür. Günlüğe yalnızca formun numarası ve hatanın türü yazılır; servisin yanıtı alıcı adresi taşıyabildiği için yazılmaz.
- Yönetici kullanıcı eklerken veya parola verirken ileti gitmezse kayıt yine yapılır, panelde uyarı çıkar. E-posta servisi bağlanmadan kullanıcı açmak için kullanıcı sayfasındaki "Register account now" bağlantısıyla parola verin. "Parolamı unuttum" ise e-posta servisi olmadan çalışmaz; ekran bunu söyler ve kullanıcıyı başka bir yöneticiye yönlendirir.
- Paketten çıkan `.env` çalışan bir e-posta hesabı içermez. Hesap tanımlanana kadar Özet ekranı, E-posta gönderimi bölümü ve `php artisan site:check` uyarır.
- Resend, Amazon SES ve Unosend HTTPS ile (443) çalışır; SMTP kapısı kapalı sunucularda da gönderir.
- Unosend açılma ve tıklama izlemesini kendiliğinden ekler; uygulama her iletide ikisini de kapatır.
- Amazon SES imzası uygulamanın içinde hesaplanır (`app/Mail/Services/SesTransport.php`); AWS'nin paketi kurulmaz. İmza, AWS'nin kendi kütüphanesinin çıktısıyla karşılaştırılarak sınanır.

## Yeni servis eklemek

`app/Settings/Sections/Mail.php` içindeki `providers()` listesine adını ve alanlarını, `app/Settings/MailTransport.php` içindeki `transport()` yöntemine göndericisini ekleyin. Resend benzeri JSON kabul eden servis için `JsonTransport` içine bir satır yeter.
