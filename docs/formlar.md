# Formlar

Panel yolu: **Formlar > Formlar**. Formu, sorularını, metinlerini ve gönderimden sonra olacakları "Formlar" yetkisi olan kullanıcı yönetir. Her değişiklik taslak olarak kaydedilebilir, önizlenir, yayımlanır ve sürüm geçmişinden geri alınır.

## Yeni form

**Yeni ekle** penceresinde ad yazılır ve bir başlangıç seçilir: boş form, kısa iletişim, teklif isteği, randevu isteği, etkinlik kaydı, iki adımlı iş başvurusu, gönüllü başvurusu, memnuniyet anketi. Şablonun soruları yedi dilde hazır gelir; hepsi sonradan değişir. Var olan form listeden kopyalanabilir; kopya yayında değildir.

Form siteye iki yolla girer:

- Sayfa düzenleyicisinde **Form** bloğu: sayfanın herhangi bir yerine.
- **Sayfadaki form** alanı: iletişim ve standart düzende içeriğin altına.

## Soru türleri

| Tür | Not |
| --- | --- |
| Ad soyad, tek satır, uzun metin, e-posta, telefon, posta adresi, web adresi | Karakter sınırı ve örnek metin yazılabilir |
| Açılır liste, tek seçim, çoklu seçim | Her satıra bir seçenek |
| Onay kutusu, bülten onayı | Bülten onayı yalnızca [bülten servisi](bulten.md) bağlıyken görünür ve baştan işaretli gelmez |
| Sayı, tarih, saat | En küçük ve en büyük sayı; yalnızca bugün ve sonrası veya öncesi |
| Yıldızla puan, sayısal ölçek | Ölçeğin iki ucunun anlamı yazılabilir |
| Dosya yükleme | Tür, boyut ve dosya sayısı seçilir |
| Güvenlik sorusu | Doğru yanıtı yazmayan gönderemez; büyük küçük harf ve aksan fark etmez |
| Gizli alan | Sayfa adresindeki bir değişkeni (ör. `?kampanya=bahar`) bildirime ekler |
| Ara başlık, yeni adım | Formu bölümlere ve adımlara ayırır; adımlarda ilerleme çubuğu görünür |

Sorular tam veya yarım satır olabilir. Bir form en çok 60 satırdır.

## Koşullu sorular

**Şu soruya bağlı göster** ile bir soru, ara başlık veya bütün bir adım yalnızca belli yanıtlarda açılır. Bağlı olunan soru daha önce gelmelidir; panel tersini kaydetmez. Gizli kalan soru zorunlu olsa da istenmez, yanıtı bildirime girmez. Kural hem tarayıcıda hem sunucuda uygulanır; sunucunun kararı geçerlidir. Betik çalışmayan tarayıcıda bütün sorular görünür ve form yine gönderilir.

## Gönderimden sonra

- Yanıtlar alıcılara e-postayla gider ([e-posta servisleri](eposta.md)). Panelde de saklanır ([Form yanıtları](#form-yanıtları)); günlüğe yazılmaz. Eksik doldurulan formun yazıları, ziyaretçiye geri gösterilene kadar şifreli oturum dosyasında durur.
- Dosyalar bildirime eklenir. Bir gönderimin toplamı en fazla 10 MB'tır. Sunucunun `upload_max_filesize` ve `post_max_size` değerleri daha küçükse panel ve form o değeri uygular.
- **Otomatik yanıt** açılırsa ilk e-posta alanındaki adrese sabit bir ileti gider. Kişinin yazdıkları bu iletiye konmaz; başkasının adresini yazan biri formu kendi metnini yollamak için kullanamaz.
- Başarı metni gösterilir veya seçilen sayfa açılır.
- "Form gönderildi" [bildirimi](webhook.md) yanıtları taşımaz.

## Form yanıtları

Panel yolu: **Formlar > Form yanıtları**. Forma ve okunma durumuna göre süzülür, CSV olarak indirilir (Excel doğrudan açar), tek tek veya toplu silinir. Yanıt eklenemez ve değiştirilemez.

- Yanıtlar, dosyalar ve dosya adları `APP_KEY` ile şifrelidir. IP adresi ve tarayıcı bilgisi tutulmaz. Dosyalar `storage/app/private/form-dosyalari` altındadır, adresle açılamaz.
- **Yanıtların saklanması** ayarı: saklama açık veya kapalı, dosyalar dahil veya değil, süre (varsayılan 180 gün) veya **Süresiz sakla**. Süresi dolanı siteye veya panele gelen ilk istek siler; cron gerekmez.
- Bir form, "Bu formun yanıtlarını panelde saklama" seçeneğiyle dışarıda bırakılır. Sağlık bilgisi gibi özel nitelikli veri soran formlarda açın.
- Saklanan dosyalar toplam 1 GB'a ulaşınca yenileri saklanmaz, yalnızca e-postaya eklenir.
- Bildirim e-postası gönderilemezse yanıt panelde kalır, ziyaretçi "gönderildi" görür ve Özet ekranında uyarı çıkar. Alıcısı olmayan form yine gönderilemez.
- **Form yanıtları** yetkisi ayrıdır ve varsayılan olarak yalnızca yöneticidedir; formu düzenleyebilen kişi yanıtları okuyamaz. İndirme ve silme Geçmiş ekranına yazılır, yanıtların kendisi yazılmaz.
- Yanıtlar [yedeğe](yedekler.md), ayar paketine, API'ye ve bildirimlere girmez. Kalıcı arşiv gerekiyorsa CSV indirin; sunucu yedeği de veritabanını içerir.

Yanıtlar kişisel veridir. Sakladığınızı, amacını ve süresini aydınlatma metninize yazın; metni hukuk danışmanınıza gösterin.

## Süre, sınır ve istenmeyen gönderim

Açılış ve kapanış zamanını seçerken kendi bilgisayarınızın saati geçerlidir. Gönderim sınırına ulaşan form kapanır ve kapalı metnini gösterir. Sınır, aynı anda gelen birkaç gönderimle az farkla aşılabilir.

Her formda görünmeyen bir tuzak alan, çok hızlı gönderim denetimi ve adres başına on dakikalık gönderim sınırı vardır. Eksik veya hatalı doldurulan form gönderim hakkından düşmez. Dış doğrulama servisi (reCAPTCHA vb.) kullanılmaz; ziyaretçinin tarayıcısı üçüncü tarafa bağlanmaz.

## Yeni soru türü eklemek

`App\Enums\FormFieldType` (ad ve özellikler), `SubmitFormRequest` (kural ve bildirimdeki yazılış), `partials/form-row.blade.php` (görünüm) ve gerekiyorsa `FormController::questionFields()` (panel alanı). Kayıtlı bir türün adı değiştirilmez.
