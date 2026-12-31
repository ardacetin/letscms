# Yol haritası

Bu maddeler geliştirilmedi.

## 1. WordPress aktarımı

Önce gerçek bir sitenin içerik ve eklenti envanteri çıkarılır, sonra araç yazılır.

| WordPress | Hedef |
| --- | --- |
| Sayfa, yazı (WXR) | Sayfalar, Haberler ve duyurular |
| Medya ve alternatif metin | Twill medya kitaplığı |
| Yazar, kategori, etiket | Karşılığı yok; envantere göre karar verilecek |
| Özel alanlar | Alan alan karar verilecek |
| SEO başlığı, açıklama, görsel | SEO alanları |
| Eski URL'ler | Yönlendirmeler |

- Deneme modu: hiçbir şey yazmadan ne olacağını raporlar.
- Mükerrer önleme: her kayıt WordPress kimliğiyle eşlenir; ikinci çalıştırma günceller, çoğaltmaz.
- Hata raporu: aktarılamayan kayıtlar, nedenleri ve eksik medya.
- Geri alma: her çalıştırma numaralanır ve yalnızca onun oluşturduğu kayıtlar silinebilir.
- Elementor ve kısa kod içeren sayfalar otomatik aktarılmaz, elle inceleme listesine ayrılır.

## 2. Müşteri ihtiyacına göre yeni araç ve servis

İlk sürümde erişilebilirlik paneli, duyuru bandı, hızlı iletişim, yukarı dön, çerez tercihleri, form yönetimi ve beş servis bağlantısı vardır. Yenisi eklenirken aynı iş kapsamına şunlar da girer: panelden yönetim, yetki, önizleme, çerez kategorisi, geri alma ve testleri. Bunlar yoksa araç tamamlanmış sayılmaz. Bağlantı `app/Settings/Sections/` altındaki bir bölümle kurulur; ayrı bir eklenti sistemi yoktur.

## 3. Haber sitelerinden önce

Büyük arşiv, arama, editoryal iş akışı ve performans gerçekçi veriyle denenir. Bugünkü sürüm haber sitesi yükü için ölçülmedi.
