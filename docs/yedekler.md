# Panelden yedekler

**Kullanıcılar ve geçmiş > Yedekler.** Yalnızca yönetici açar. Terminal, cron ve `mysqldump` gerekmez; PHP'nin `zip` eklentisi gerekir.

## Ne girer, ne girmez

| Yedekte var, geri yüklemede değişir | Yedekte yok, geri yüklemede olduğu gibi kalır |
| --- | --- |
| Sayfalar, haberler, formlar, yönlendirmeler ve sürüm geçmişleri | Kullanıcılar, parolalar, iki aşamalı giriş |
| Yayındaki ve taslaktaki bütün site ayarları, ayar sürümleri, ön ayarlar | Servis parolaları, API anahtarları, `.env` |
| Görsel ve belgeler (istenirse) | Form yanıtları, geçmiş, çerez tercihleri, bildirim ve yapay zekâ kayıtları |

Dosya bu yüzden parola veya ziyaretçi verisi taşımaz, ama yayımlanmamış taslakları taşır. Güvenli yerde saklayın.

## Yedek alma

- **Yedek al:** hemen alınır ve siz silmeden silinmez.
- **Otomatik yedek:** aynı menüdeki ekrandan günlük veya haftalık açılır, varsayılan olarak kapalıdır. Süresi gelince paneli açan ilk kullanıcının sayfası gönderildikten sonra alınır. Seçilen sayıdan eskileri silinir. Ayar ekranının sağ sütunu yedeğin yerini, son ve sıradaki yedeği gösterir. Alınamazsa nedeni Yedekler ekranında görünür ve bir saat sonra yeniden denenir.

Yedekler sitenin sunucusunda durur; sunucu kaybına karşı **İndir** ile başka yere de alın. Dosyalar APP_KEY ile imzalıdır: sunucu tümden kaybedilirse yedeği açmak için `.env` içindeki `SITE_KEY` ve `APP_KEY` de gerekir. İkisini parola kasasında saklayın.

2 GB üstü medya panelden yedeklenmez; hosting panelini kullanın.

## Geri yükleme

1. Listede **Geri yükle** deyin; ekran şimdiki ve yedekteki kayıt sayılarını gösterir.
2. Onaylayın. Önce şimdiki içeriğin yedeği alınır, sonra içerik tek işlemde değişir. Hata olursa site olduğu gibi kalır.
3. Vazgeçerseniz listedeki **Geri yüklemeden önce** yedeğini geri yükleyin.

Medyada yalnızca eksik veya bozulmuş dosyalar geri gelir; sonradan eklenenler silinmez. Geri yükleme sırasında açık kalan düzenleme sayfaları kaydedilemez, yenilenmesi istenir.

Bilgisayardaki yedek aynı ekrandan yüklenir. Dosya sunucunun yükleme sınırını aşıyorsa dosya yöneticisiyle `storage/app/private/yedekler` dizinine koyun (paketle kurulumda `uygulama/storage/...`, betikle kurulumda `shared/storage/...`).

Açılmayan yedekler:

- Başka kurulumda alınmış veya değiştirilmiş dosya. Siteler arasında ayar taşımak için **Ayar paketi** vardır.
- Veritabanı yapısı farklı bir sürümde alınmış dosya. Önce ekranda yazan sürümü kurun.

## Siteyi sıfırlama

**Kullanıcılar ve geçmiş > Siteyi sıfırla.** Siteyi ilk kurulduğu güne döndürür. Üç ekranda üç kez "Emin misiniz?" diye sorar; sonuncusu sitenin adını ve panel parolanızı ister. Onaylar 10 dakika geçerlidir, sırası sunucuda denetlenir.

| Silinir | Kalır |
| --- | --- |
| Sayfalar, haberler, formlar, yönlendirmeler, 404 listesi | Kullanıcı hesapları ve iki aşamalı giriş |
| Görseller ve belgeler | Geçmiş ve çerez tercihi kayıtları |
| Bütün site ayarları ve sürümleri | Yedekler |
| Form yanıtları, servis parolaları, API anahtarları, bildirim kayıtları | `.env`: alan adı, veritabanı, `APP_KEY` |

Önce yedek alınır; alınamazsa hiçbir şey silinmez. Vazgeçerseniz Yedekler ekranındaki **Site sıfırlanmadan önce** yedeğini geri yükleyin. Form yanıtları, servis parolaları ve API anahtarları yedeğe girmediği için geri gelmez. Medya 2 GB'ı aşıyorsa son ekranda medya işaretini kaldırmanız gerekir; o durumda görseller de geri gelmez.

## Sunucudaki betikten farkı

`./site backup` ([dağıtım](dagitim.md#yedekler)) kullanıcılar dahil bütün veritabanını alır ve sürüm yüklerken kendiliğinden çalışır. Panel yedeği içeriği geri almak içindir; sunucu taşımada ve veritabanı kaybında betiğin veya hosting panelinin yedeğini kullanın.

Yeni bir tablo eklendiğinde adı `App\Backup\Contents` içindeki iki listeden birine yazılır; yazılmazsa test durur. Sıfırlamada ne olacağı `App\Backup\SiteReset` içindedir, onu da ayrı bir test denetler.
