# Tasarım kütüphanesi

43 görünüm dört ailededir: 10 üst menü, 8 alt bilgi, 15 açılış alanı, 10 haber kartı. Hepsi `config/designs.php` içindeki tek listede kayıtlıdır; panel, önizleme ve site aynı listeyi ve aynı Blade dosyalarını kullanır.

| Aile | Kim seçer | Nerede |
| --- | --- | --- |
| Üst menü, alt bilgi | Görünüm yetkisi olan | Görünüm > Tema ayarları veya Tasarım kütüphanesi |
| Açılış alanı | Editör, yöneticinin açtıklarından | "Açılış alanı" bloğu, "Görünüm" alanı |
| Haber kartı | Editör, yöneticinin açtıklarından | "Son haberler" bloğu ve haber listesi sayfası |

## Panelde

`/admin/tasarim-kutuphanesi`, üretimde de yalnızca Görünüm yetkisi olan kullanıcıya açılır. Genel erişime açık bir katalog yoktur.

- **Liste:** Türkçe arama ve aile süzgeci. Süzgeç adrese yazılır, bağlantı olarak paylaşılabilir. Örnek, görünüm açıldığında yüklenir.
- **Görünüm sayfası:** 390, 768 ve 1440 pikselde canlı örnek; uzun başlık, görselsiz, uzun menü, sıfır haber, tek haber durumları; kimliği kopyalama.
- **Sayfa oluştur:** dört aileden seçim tek ana sayfada birleşir. Seçim adlandırılıp ayar grubu olarak saklanabilir.
- **Uygula ve yayınla:** siteyi hemen seçilen tasarıma geçirir. Yayını engelleyen bir sorun varsa seçim taslakta kalır ve sorun gösterilir.
- **Taslağa uygula:** seçimi yalnızca Tema ayarları taslağına yazar; site, taslak yayımlanınca değişir. Önceki tasarıma Sürümler listesinden dönülür.

Örnek içerik koddan gelir, veritabanına yazılmaz. Örneklerdeki formlar hiçbir yere gönderilmez.

Görünüm şu sırayla bulunur: sitenin kendi dosyası, seçili ortak görünüm, ailenin varsayılanı (`header-inline`, `footer-contact`, `hero-split`, `card-stacked`). Eski veya kapatılmış bir seçim sayfayı düşürmez, sitenin varsayılanı görünür. Bilinmeyen `SITE_KEY` sayfayı 503 ile durdurur, başka siteye geçilmez.

## Yeni sitenin başlangıç değerleri

`site.json` içindeki `design`, `services` ve `categories` yalnızca ilk kurulumda okunur ve veritabanına yazılır. Sonraki sürümler panelde yapılan seçimi ezmez; dosyayı değiştirmek çalışan bir siteyi değiştirmez.

```json
{
    "key": "ornek-vakif",
    "locales": ["tr"],
    "design": {
        "header": "header-donation",
        "footer": "footer-donation",
        "hero": { "default": "hero-campaign", "allowed": ["hero-campaign", "hero-event", "hero-split"] },
        "card": { "default": "card-dateline", "allowed": ["card-dateline", "card-stacked"] }
    }
}
```

`allowed` yazılmazsa o ailedeki her görünüm editöre açıktır. Renk ve yazı tipi varsayılanları `theme.css` içindedir. `site:check` tanınmayan kimliği ve geçersiz değeri bildirir.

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
4. `resources/library/ornek.php` içine örnek içeriğini, `semalar.php` içine küçük şemasını ekleyin.
5. `DesignLibraryTest` içindeki aile sayısını güncelleyin, testleri çalıştırın ve panelde kütüphaneyi açıp üç genişliğe, içerik durumlarına bakın. `php artisan serve` ile birlikte `npm run dev` değişikliği anında gösterir.

Yayındaki siteler bozulmasın diye:

- Kullanımdaki bir görünümün düzenini değiştirecek yenilik yeni kimlikle eklenir (`hero-split-2` gibi değil, ne yaptığını anlatan bir adla).
- Kimlik silinmez. Kaldırmak gerekiyorsa önce bütün sitelerin panelinde ve içeriğinde kullanılmadığından emin olun. Yine de kalan bir kayıt sayfayı düşürmez, sitenin varsayılanı görünür.
- `components/ui/` ve `resources/css/app.css` bütün siteleri etkiler. Değişiklikten sonra her site anahtarıyla derleyip ana sayfalarına bakın.

## Yeni yazı tipi veya ölçü

Yazı tipi dosyası `resources/css/fonts/` altına, adı `config/designs.php` sonundaki `fonts` ve `font_names` listelerine eklenir. Seçilebilen bütün yazı tipleri her pakette bulunur; tarayıcı yalnızca kullanılanı indirir. Ölçüler aynı dosyadaki `scales` listesindedir ve panelde kendiliğinden görünür.
