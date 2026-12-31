# Yapay zekâ yardımı

Panel yolu: **Entegrasyonlar > Yapay zekâ**. Yalnızca yönetici ayarlar. Kapalı başlar; kapalıyken panelde düğmesi görünmez, dosyası yüklenmez, hiçbir servise istek gitmez. Ziyaretçinin gördüğü sitede hiçbir şey değişmez.

| Servis | Anahtar nereden alınır | Önerilen model | Daha ucuz modeller |
| --- | --- | --- | --- |
| Claude | [Claude Console](https://platform.claude.com/) > API Keys | `claude-opus-5-6` | `claude-sonnet-5-6`, `claude-haiku-5-5` |
| ChatGPT (OpenAI) | [OpenAI Platform](https://platform.openai.com/) > API keys | `gpt-6.2-sol` | `gpt-6.1-terra`, `gpt-6-luna` |
| Gemini | [Google AI Studio](https://aistudio.google.com/) | `gemini-3.8-flash` | `gemini-3.5-flash-lite` |

Anahtar site sahibinindir; ücret onun servis hesabına yazılır. ChatGPT Plus veya Claude Pro gibi abonelikler API anahtarı yerine geçmez.

1. Servisi seçin, anahtarı yapıştırın, yardımı açın ve kaydedin.
2. "Bağlantıyı sına" düğmesine basın. Metin gönderilmez, ücret yazılmaz.
3. Yayımlayın. Düğmeler metin alanlarında görünür.
4. Servisin kendi panelinden de aylık harcama sınırı koyun.

## Ne yapar?

- **Alan düğmesi.** Çok dilli her metin alanının sağ üstünde "Yapay zekâ" düğmesi çıkar: sayfa ve haber başlığı, özet, bloklar, formlar, menüler, site ayarları. Yazar, sayfanın içeriğinden çıkarır, düzeltir, sadeleştirir, kısaltır, genişletir, özetler, SEO'ya uygun hâle getirir, tarifinize göre değiştirir, başka dilden çevirir.
- **Bütün metinleri çevir.** Sağ sütundadır. Boş alanları doldurur; isterseniz dolu alanları da yeniden çevirir. Uzun sayfa birkaç istekte çevrilir.
- **SEO alanlarını doldur.** Boş SEO başlığını, SEO açıklamasını ve özeti sayfanın içeriğinden önerir.
- **Alternatif metin.** Görselin alt metin alanında, sayfa düzenlerken ve medya kitaplığında, görsele bakarak öneri yazar.

Öneri önce pencerede görünür. Siz "Alana yerleştir" demeden alana girmez, kaydetmeden siteye yansımaz; "Önceki metne dön" eski metni geri getirir. Medya kitaplığı alanları Twill tarafından kendiliğinden kaydedilir. Karakter sınırını aşan öneri uyarıyla gösterilir.

Öneri yanlış bilgi içerebilir. Yayımlamadan önce okuyun; tarih, tutar, ad ve çeviri doğruluğu size aittir.

## Servise ne gider?

- Yardım istenen alanın metni, alanın adı, dili ve karakter sınırı; yazdığınız istek; "Kurumun yazım dili" metni.
- "Sayfanın içeriğinden yaz" ve "SEO alanlarını doldur" seçilince sayfadaki diğer metinler.
- Alternatif metinde görselin küçültülmüş, çekim bilgileri (konum, cihaz) silinmiş kopyası.

Form yanıtları, ziyaretçi verileri, kullanıcı hesapları, parolalar ve dosyanın aslı gitmez. İstek ziyaretçinin değil sunucunun bağlantısından çıkar.

Gemini'nin ücretsiz katmanında Google, gönderilen metni ürünlerini geliştirmek için kullanabilir; kurum içeriği için faturalı hesap kullanın.

Servisler yurt dışındadır. Metinde veya görselde kişisel veri varsa (ör. haberdeki ad ve fotoğraf) bu bir aktarımdır; aydınlatma metninizi ve servisin sözleşmesini hukuk danışmanınıza gösterin. OpenAI ve Gemini isteklerinde servis tarafında saklama kapatılır (`store: false`); servislerin kötüye kullanım denetimi için tuttuğu kayıtlar kendi koşullarına bağlıdır. `claude-opus-5-6` istekleri 30 gün saklanmasını şart koşar; hesabınızda sıfır saklama anlaşması varsa başka bir Claude modeli yazın.

## Sınırlar ve kayıtlar

- Aylık istek sınırı 500 başlar. Dolunca yardım ay sonuna kadar durur; yönetici yükseltebilir. Kişi başına dakikada 30 istek kabul edilir.
- Sitede yalnızca aylık istek ve birim (token) sayısı tutulur, bağlantı sınama sayfasında görünür. İstenen ve üretilen metin saklanmaz, günlüğe yazılmaz.
- Anahtar şifreli saklanır; panelde, geçmişte, önizlemede ve ayar paketinde görünmez.
- Editörler varsayılan olarak kullanabilir; ayarlardan kapatılır. Yardım kimseye düzenleyemediği bir alanı açmaz.

## Yeni servis veya iş eklemek

Servis: `app/Assistant/Services/` altında `Service` sınıfını genişletin, `Assistant` içindeki iki listeye ekleyin ve "Yapay zekâ" bölümüne `<ad>_key`, `<ad>_model` alanlarını yazın. Önerilen modeli yenilemek için servisin `recommended()` değerini değiştirin; model alanını boş bırakan siteler sürümle birlikte yeni modele geçer.

İş: `App\Assistant\Task` listesine ekleyin; pencere listeyi oradan alır.
