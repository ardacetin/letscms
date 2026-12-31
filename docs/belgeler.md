# Belgeler

PDF ve ofis belgeleri medya kütüphanesinin **Dosyalar** sekmesinde durur. Panelde üstteki **Medya** bağlantısından veya belge seçilen herhangi bir alandan açılır. Görme ve yükleme yetkisi görsellerle aynıdır.

## Nerede kullanılır?

| Yer | Nasıl? |
| --- | --- |
| "Belgeler" bloğu | Her satıra ad, dosya ve istenirse açıklama yazılır. Sitede türü ve boyutuyla listelenir |
| Düğme ve bağlantılar | Açılış, kart ve çağrı bloklarında "İç sayfa" yerine "Belge" seçilir |
| Menüler | İçerik ve menüler > Menüler. Bağlantıda "Belge" listesinden seçilir, menü metni yazılır |

Güncellemeden önce kurulmuş sitede editörün blok listesi korunur. Editör "Belgeler" bloğunu ancak yönetici **İçerik seçenekleri > Editörün ekleyebileceği bloklar** altında açınca ekler.

## Kurallar

- Türler: PDF, DOCX, XLSX, PPTX, ODT, ODS, ODP, DOC, XLS, PPT. Tür dosyanın içeriğinden doğrulanır; makrolu Office belgeleri, ZIP, HTML ve SVG kabul edilmez.
- Sınır 16 MB'tır; `.env` içinde `FILE_LIBRARY_FILESIZE_LIMIT` ile değişir. Sunucunun `upload_max_filesize` ve `post_max_size` değerleri daha küçükse onlar geçerlidir.
- Dosya adı adrese uygun hâle getirilir: "Çalışma Yönetmeliği.pdf", `calisma-yonetmeligi.pdf` olur.
- Her dile ayrı dosya verilebilir. O dilde dosya yoksa ana dildeki dosya, dilinin adıyla birlikte listelenir.

## Değiştirme ve silme

- Kütüphanedeki "değiştir" düğmesi yeni dosyayı bütün blok, düğme ve menülerde aynı anda geçerli yapar. Dosyanın adresi değişir; metne elle yapıştırılmış adresler çalışmaz olur.
- Sayfada kullanılan belge silinemez. Menüde kullanılan belge silinirse bağlantısı menüden kalkar.
- Silinen veya değiştirilen dosya sunucudan da kaldırılır.

**Yüklenen belge, taslak bir sayfada kullanılsa bile adresini bilen herkese açıktır.** Yayımlanmaması gereken belgeyi yüklemeyin.
