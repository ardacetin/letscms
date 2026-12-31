# Tasarım kütüphanesi

43 görünüm dört ailededir: 10 üst menü, 8 alt bilgi, 15 açılış alanı, 10 haber kartı. Hepsi `config/designs.php` içindeki tek listede kayıtlıdır; katalog, panel ve ön yüz aynı listeyi ve aynı Blade dosyalarını kullanır.

| Aile | Kim seçer | Seçim nerede durur |
| --- | --- | --- |
| Üst menü, alt bilgi | Geliştirici | `site.json`, `design.header` ve `design.footer` |
| Açılış alanı | Editör, izin verilenlerden | "Açılış alanı" bloğu, "Görünüm" alanı |
| Haber kartı | Editör, izin verilenlerden | "Son haberler" bloğu ve haber listesi sayfası |

## Katalogda çalışmak

`http://localhost:8000/tasarim-kutuphanesi` yalnızca `APP_ENV=local` iken açılır. Üretimde rota kayıtlı değildir ve `tasarim-kutuphanesi/` dizini pakete girmez.

- Liste: Türkçe arama ve aile süzgeci. Süzgeç adrese yazılır, bağlantı olarak paylaşılabilir.
- Görünüm sayfası: canlı örnek, 390, 768 ve 1440 piksel, içerik durumları (uzun başlık, görselsiz, uzun menü, sıfır haber, tek haber, bağlı olmayan hizmet), kullandığı alanlar.
- Sayfa oluştur: dört aileden seçim, tek bir ana sayfada birleşir. Seçimler tarayıcıda saklanır.
- Kimlikler: "Dalgakıran" (ajans) ve "Körfez Günlüğü" (haber yayını) kurmacadır. "Bu site", kurulumun kendi temasını ve özel görünümlerini gösterir.

Örnek içerik koddan gelir, veritabanına yazılmaz. Formlar hiçbir yere gönderilmez.

## Seçimi müşteriye aktarmak

"Tema ayarlarını kopyala" düğmesinin verdiği JSON'daki `design` bölümünü `resources/sites/<anahtar>/site.json` içine koyun:

```json
{
    "key": "ornek-vakif",
    "locales": ["tr"],
    "design": {
        "header": "header-donation",
        "footer": "footer-donation",
        "hero": { "default": "hero-campaign", "allowed": ["hero-campaign", "hero-event", "hero-split"] },
        "card": { "default": "card-dateline", "allowed": ["card-dateline", "card-stacked"] },
        "tokens": {
            "color-brand": "#0b5a4a",
            "color-on-brand": "#ffffff",
            "font-display": "bricolage-grotesque",
            "font-body": "hanken-grotesk",
            "spacing-section": "clamp(3rem, 7vw, 6rem)",
            "radius-media": "0"
        }
    },
    "services": {
        "donation": { "url": "https://bagis.example.org" },
        "newsletter": { "action": "https://bulten.example.org/kayit", "field": "email" },
        "search": { "action": "https://arama.example.org", "field": "q" }
    },
    "categories": [
        { "key": "saha", "label": { "tr": "Sahadan" } }
    ]
}
```

Sonra `npm run build` ve `php artisan site:check` çalıştırın. `site:check` tanınmayan kimliği, geçersiz tema değerini ve eksik yazı tipini bildirir.

- `allowed` yazılmazsa o ailedeki her görünüm editöre açıktır. Editörün seçimi sunucuda da denetlenir.
- `tokens`, `theme.css` içindeki aynı adlı değişkeni ezer. Kullanılabilen adlar ve yazı tipleri `config/designs.php` sonundadır. Bir siteye kalıcı tema yazıyorsanız değerleri `theme.css` içinde tutmak da yeterlidir.
- `services` içinde olmayan hizmetin düğmesi veya formu sitede görünmez. Uygulamanın kendi arama veya bülten sistemi yoktur; adres dış hizmetindir. Bülten formu `POST`, arama formu `GET` gönderir.
- `categories` boşsa kategori alanı panelde görünmez ve kartlarda "Haber" veya "Duyuru" yazar. Kullanımdaki bir kategori anahtarını değiştirmeyin; eski haberler etiketini kaybeder.

Görünüm şu sırayla bulunur: sitenin kendi dosyası, seçili ortak görünüm, ailenin varsayılanı (`header-inline`, `footer-contact`, `hero-split`, `card-stacked`). Bilinmeyen `SITE_KEY` sayfayı 503 ile durdurur, başka siteye geçilmez.

## Bir siteye özel görünüm

Ortak dosyanın aynısını sitenin altına koyun; kimlik değişmez, yalnızca o site etkilenir:

```
resources/views/components/designs/card/stacked.blade.php                       ortak
resources/sites/<anahtar>/views/components/designs/card/stacked.blade.php       yalnızca o site
```

Örnek: `kuzey-atolye` haber kartını ve üst üste binen açılışı böyle değiştirir.

## Yeni görünüm eklemek

1. `resources/views/components/designs/<aile>/<ad>.blade.php` dosyasını yazın. Renk, yazı tipi ve boşluk için tema değişkenlerini kullanın.
2. `config/designs.php` içine yeni bir kimlikle kaydedin: ad, açıklama, alanlar, zorunlu alanlar, boş alan davranışı.
3. Açılışta yeni bir alan gerekiyorsa `Hero` bloğuna `onlyFor` ile ekleyin. Alan, görünüm değişince gizlenir ama silinmez.
4. `tasarim-kutuphanesi/ornek.php` içine örnek içeriğini, `semalar.php` içine küçük şemasını ekleyin.
5. `DesignLibraryTest` içindeki aile sayısını güncelleyin, testleri çalıştırın ve katalogda üç genişliğe, içerik durumlarına bakın.

Yayındaki siteler bozulmasın diye:

- Kullanımdaki bir görünümün düzenini değiştirecek yenilik yeni kimlikle eklenir (`hero-split-2` gibi değil, ne yaptığını anlatan bir adla).
- Kimlik silinmez. Kaldırmak gerekiyorsa önce bütün `site.json` dosyalarında ve sitelerin içeriğinde kullanılmadığından emin olun. Yine de kalan bir kayıt sayfayı düşürmez, sitenin varsayılanı görünür.
- `components/ui/` ve `resources/css/app.css` bütün siteleri etkiler. Değişiklikten sonra her site anahtarıyla derleyip ana sayfalarına bakın.
