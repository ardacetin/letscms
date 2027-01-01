# İçerik türleri ve özel alanlar

Sayfa ve haber dışında kalan içerik (portfolyo, ekip, referans, etkinlik, ürün) için panelden kendi türünüzü tanımlarsınız. Kod, terminal veya eklenti gerekmez.

## Yeni tür

1. **İçerik ve menüler > İçerik türleri > Yeni ekle.** Adı yazın, hazır şablon seçin (portfolyo, ekip, referans, etkinlik, ürün) veya boş başlayın.
2. Alanları ekleyin, sıralayın, **Kaydet ve yayınla** deyin.
3. Tür **İçerik ve menüler** bölümünde kendi adıyla görünür. Editör kayıtları oradan ekler.

Türü yalnızca genel ayar yetkisi olan kişi tanımlar. Kayıtları ve kategorileri içerik yetkisi olan herkes düzenler.

## Alan türleri

| Alan | Not |
| --- | --- |
| Kısa metin, uzun metin, zengin metin | Her dilde ayrı yazılır |
| Sayı | Birim eklenir (m², TL) |
| Tarih, tarih ve saat | Liste bu alana göre sıralanabilir |
| Tek seçim, çoklu seçim | Seçenekler satır satır yazılır, dillere çevrilir |
| Evet / hayır | |
| Görsel, fotoğraf galerisi, belge | Medya kütüphanesinden seçilir |
| Web adresi, e-posta, telefon, YouTube videosu | Biçimi denetlenir; video ziyaretçi izin verince yüklenir |
| Başka kayıtlarla ilişki | Ör. projede çalışan ekip üyeleri |
| Tekrarlanan alan grubu | Altına işaretli alanlar eklenir; ör. program satırları |
| Ara başlık | Formu ve kaydın sayfasını bölümlere ayırır |

Her alan zorunlu yapılabilir, listede gösterilebilir veya siteden gizlenebilir. Bir türde en çok 60 alan olur.

Alan silinirse yazılmış değerler kaybolmaz; sitede görünmez olur. Türün önceki sürümüne dönülünce geri gelir.

## Sitede

- Liste sayfası türün adresinde açılır: `/portfolyo`. Kategori süzgeci ve sayfalama hazırdır. Üç görünüm vardır: görsel ızgarası, görsel ve bilgiler, sade liste.
- Her kaydın kendi sayfası olur: `/portfolyo/liman-projesi`. Alanlar, görseller ve isteğe bağlı içerik blokları burada görünür.
- Liste ve kayıt sayfası ayrı ayrı kapatılabilir. **İçerik listesi** bloğu, seçtiğiniz türün kayıtlarını herhangi bir sayfada gösterir.
- Türün listesi Menüler'de sayfa gibi seçilir. Kayıtlar site içi aramaya ve site haritasına girer; ikisi de türün ayarından kapatılır.
- Türün adresi değişirse eski bağlantılar yenisine yönlenir.
- Bir dilde kaydı olmayan türün liste sayfası o dilde açılmaz.

Tür tanımı da taslak, önizleme, yayın ve sürüm geçmişiyle çalışır. Yayından kaldırılan türün listesi ve kayıtları siteden kalkar, panelde durur.

## WordPress'ten

Eski sitenin özel yazı türleri (ör. `portfolio`) aktarımda yeni içerik türüne dönüşür; kategorileri ve adresleri korunur. ACF alanları istenirse gelir: [WordPress'ten aktarma](wordpress-aktarimi.md#özel-yazı-türleri).

## API ve MCP

`GET /api/v1/types` türleri ve alan adlarını verir; kayıtlar `entries` ile okunur ve yazılır: [API](api.md).
