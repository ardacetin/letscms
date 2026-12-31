# Bildirimler (webhook)

Sitede bir olay olunca verdiğiniz adrese imzalı bir `POST` isteği gider. Varsayılan olarak kapalıdır; yalnızca kullanıcıları yönetebilen kişi açar.

## Açma

1. **Entegrasyonlar > Bildirimler (webhook)** bölümünde adresi, olayları ve imza anahtarını yazıp yayımlayın. En çok üç adres tanımlanır.
2. **Entegrasyonlar > Bildirim kayıtları** ekranından deneme gönderin. Teslim edilemeyenler aynı ekranda görünür ve yeniden gönderilebilir.

| Olay | Ne zaman |
| --- | --- |
| `content.published` | Sayfa veya haber yayımlandı |
| `content.updated` | Yayındaki içerik değişti |
| `content.unpublished` | Yayından kaldırıldı |
| `content.deleted` | Yayındaki içerik silindi |
| `form.submitted` | Form gönderildi; yalnızca formun adı ve zamanı |
| `settings.published` | Site ayarı yayımlandı; yalnızca bölüm adları |

```json
{"type": "content.published", "timestamp": "2026-05-04T09:00:00+03:00",
 "data": {"id": 12, "type": "articles", "title": {"tr": "Yeni atölye"}, "urls": {"tr": "https://…"}, "publish_at": null}}
```

İleri tarihli haber, panelde yayımlandığı anda bildirilir; `publish_at` alanı görüneceği zamanı verir. Taslak ve önizleme bildirim üretmez. İçeriğin tamamı gerekiyorsa [API](api.md) ile okunur.

## İmzayı doğrulama

Biçim [Standard Webhooks](https://www.standardwebhooks.com) ile aynıdır; hazır kitaplıkları kullanılabilir. `webhook-id`, `webhook-timestamp` ve gövde noktayla birleştirilir, `whsec_` sonrasındaki base64 anahtarla HMAC-SHA256 alınır:

```php
$imza = 'v1,'.base64_encode(hash_hmac('sha256', "$id.$zaman.$govde", base64_decode(substr($anahtar, 6)), true));
hash_equals($imza, $_SERVER['HTTP_WEBHOOK_SIGNATURE']) && abs(time() - $zaman) < 300 || exit(http_response_code(401));
```

Aynı bildirim birden çok kez gelebilir; `webhook-id` aynı kalır, tekrarını bununla ayırın.

## Teslim

- Alıcı 5 saniyede 2xx yanıt vermelidir. Aksi hâlde 1, 5, 30 dakika, 2 ve 12 saat sonra yeniden denenir. Sunucuda cron gerekmez; denemeyi siteye gelen ilk istek başlatır, bu yüzden az ziyaret alan sitede gecikebilir.
- Yalnızca internete açık `https://` adresleri (port 443) kabul edilir. İç ağa çıkan alan adları ve yönlendirmeler reddedilir.
- Yalnızca canlı kurulum gönderir. Yerel ve deneme kurulumunda kayıt "gönderilmedi" olarak durur.
- Kayıtlar 30 gün sonra silinir. Alıcının adresinin tamamı ve yanıtının içeriği kaydedilmez.
