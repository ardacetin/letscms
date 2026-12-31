# Bülten

Panel yolu: **Entegrasyonlar > Bağlı servisler > Bülten**. Alan iki yerde çıkar: "Bülten alanlı" alt bilgide ve sayfalara eklenen "Bülten kaydı" bloğunda. Servis seçilmediyse ikisi de görünmez.

| Servis | Panelde istenen | E-postayla onay |
| --- | --- | --- |
| Mailchimp | API anahtarı, hedef kitle kimliği (Audience ID) | Panelden; açık başlar |
| MailerLite | API anahtarı, isteğe bağlı grup kimliği (Group ID) | MailerLite hesabının Subscribe settings ayarı |
| Dış kayıt adresi | `https://` adresi ve e-posta alanının adı | Adresin sahibi belirler |

1. Servisi ve anahtarı yazıp kaydedin.
2. "Yayına hazırla" sayfasındaki bağlantı denemesine basın; listelerinizin adları ve kimlikleri görünür.
3. Kimliği yazın, yeniden kaydedin ve yayımlayın.

## Bilinmesi gerekenler

- Mailchimp ve MailerLite kaydını bu sunucu yapar. Ziyaretçinin tarayıcısı servise bağlanmaz, servis çerez bırakmaz; bu yüzden çerez izni gerekmez. Yine de servisi aydınlatma metninize yazın.
- E-posta adresi sitede saklanmaz ve günlüğe yazılmaz; bir formla birlikte yazıldıysa ve form eksikse, sayfa yeniden açılana kadar şifreli oturum dosyasında durur. Hata olursa yalnızca servisin adı ve yanıt kodu yazılır.
- Mailchimp'ten ayrılmış biri yeniden kaydolursa onay iletisi alır; bağlantıya basmadan listeye dönmez. MailerLite böyle bir kaydı reddeder; ziyaretçi "yapılamadı" iletisini görür.
- Canlı olmayan kurulum gerçek kayıt göndermez, ziyaretçiye başarı iletisi gösterir. Önizlemede düğme kapalıdır.
- Aynı bağlantıdan on dakikada en fazla `CONTACT_RATE_LIMIT` kadar form ve bülten gönderimi kabul edilir. Görünmeyen bir alan basit botları ayıklar.
- Anahtar şifreli saklanır; panelde, geçmişte ve ayar paketinde görünmez.

## Yeni servis eklemek

`app/Newsletter/Services/` altında `Service` sınıfını genişletin, `Newsletter` içindeki iki listeye ekleyin ve "Bağlı servisler" bölümüne `<ad>_key`, `<ad>_list` alanlarını yazın.
