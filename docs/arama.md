# Site içi arama

Panel yolu: **Entegrasyonlar > Bağlı servisler > Arama ve bağış**. Kapalı gelir.

| Ayar | Sonuç |
| --- | --- |
| Site içi aramayı aç | Sonuç sayfası açılır, 404 sayfasına arama alanı eklenir, arama odaklı üst menü ve açılış görünümleri bu sayfaya bağlanır |
| Üst menüde arama bağlantısı göster | Üst menüde büyüteç, mobil menüde arama alanı çıkar |
| Dış arama sayfası adresi | Site içi arama kapalıyken aramayı başka bir servise gönderir |

## Nerede arar?

Sayfa, haber ve duyuruların başlığında, özetinde, bloklarında ve haber yazarının adında. Yalnızca ziyaretçinin bulunduğu dildeki metne bakar.

Sonuçlarda çıkmayanlar: taslaklar, ileri tarihli haberler, o dilde kapalı kayıtlar ve arama motorlarına kapatılan sayfalar.

- Yazılan sözcüklerin hepsi geçmelidir; sıraları fark etmez. Tek harfler dikkate alınmaz.
- Büyük harf ve Türkçe karakter fark etmez: "cig guvenligi", "Çığ güvenliği" başlığını bulur.
- Başlığında geçenler önce gelir, sonra yeni değişenler.

## Adres

Türkçede `/arama`, İngilizcede `/search`, Almancada `/suche`, Fransızcada `/recherche`, İspanyolcada `/buscar`, Rusçada `/poisk`, Arapçada `/bahth`. Varsayılan olmayan dillerde başına dil kodu gelir (`/en/search`). Bu adresi kullanan bir sayfa varsa panel yayımlamadan önce uyarır.

Sonuç sayfası arama motorlarına kapalıdır.

## Gizlilik ve sınırlar

- Uygulama ne arandığını kaydetmez. Aranan sözcük adreste yer aldığı için sunucunun erişim günlüğünde ve ziyaretçi izin verdiyse Google Analytics'te görünebilir.
- Aynı bağlantıdan dakikada en fazla 40 arama yapılır.
- Panel önizlemesinde sonuç sayfası açılır ama form gönderilmez; önizleme hiçbir formu göndermez.
- 5000 haberle denendi: ilk arama 3 saniye, sonrakiler 0,1-0,3 saniye sürdü. İlk aramada metinler hazırlanır; çok büyük arşivde hazırlık sonraki aramada tamamlanır.
