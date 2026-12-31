# Diller

Hazır diller: Türkçe, İngilizce, Almanca, Fransızca, İspanyolca, Rusça ve Arapça. Yönetici **Genel ayarlar > Diller ve saat** bölümünde sitede kullanılacak dilleri ve varsayılan dili seçer.

## Yeni dil açılınca

| Yer | Sonuç |
| --- | --- |
| Adresler | Varsayılan dil ön eksiz, diğerleri `/de`, `/ar` ön ekiyle. Arap ve Kiril harfli başlıklardan Latin harfli adres üretilir |
| Hazır metinler | Menü, arama, form, hata, çerez, erişilebilirlik ve araç metinleri o dilde gelir. Panelde değiştirilen metinler korunur, boşaltılanlar boş kalır |
| Sayfa ve haberler | Düzenleme ekranında dil seçimi çıkar. Çevrilmeyen içerik o dilde görünmez, Türkçesi gösterilmez |
| Dil seçimi | Üst menüde, yalnızca içeriğin yayında olan dilleriyle. Üçten fazla dil açılır liste olur |
| Yazım yönü | Arapçada bütün görünümler sağdan sola döner. Panelde seçilen "sağ" ve "sol" köşeler de yer değiştirir |
| Arama motorları | `lang`, `hreflang`, `x-default`, `og:locale`, site haritası ve yapısal veri |
| Formlar | Alanlar, seçenekler ve hata iletileri ziyaretçinin dilinde. Kuruma giden e-posta sitenin varsayılan dilindedir ve ziyaretçinin dilini yazar |
| API, MCP, webhook | Bütün açık diller okunur ve yazılır; `get_site` dilleri verir, form bildirimi dili taşır |

Dil kapatılınca içeriği silinmez. Adresi dil koduyla aynı olan bir sayfa varsa (ör. `/de`) dil, sayfanın adresi değişmeden yayımlanmaz.

## Hukuki metinler

Çerez ve hukuki dayanak metinlerinin çevirileri başlangıç metnidir. Dili yayımlamadan önce o ülkenin kurallarına göre gözden geçirin.

## Başka bir dil eklemek

1. `lang/tr/site.php` dosyasını `lang/<kod>/site.php` olarak kopyalayıp çevirin. `direction` (`ltr`, `rtl`), `og_locale`, `news_base` ve `thousands` değerlerini de yazın.
2. `lang/de/validation.php` dosyasını örnek alıp `lang/<kod>/validation.php` yazın.
3. Kodu `tests/Feature/LanguageTest.php` içindeki listeye ekleyin; test eksik metni bulur.

Dil, başka bir kod değişikliği gerekmeden panelde çıkar.
