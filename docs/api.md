# API

Başka bir yazılımın (stok programı, mobil uygulama, otomasyon) siteyle konuşması için. Varsayılan olarak kapalıdır.

## Açma

1. **Entegrasyonlar > API ve MCP erişimi** bölümünde API'yi açın ve yayımlayın.
2. **Entegrasyonlar > API anahtarları** ekranında, bağlanacak her yazılım için ayrı bir anahtar açın. Anahtar yalnızca bir kez gösterilir; veritabanında özeti durur.
3. İstekleri `Authorization: Bearer <anahtar>` başlığıyla `https://<alan-adı>/api/v1` adresine gönderin.

İki ekranı da yalnızca kullanıcıları yönetebilen kişi görür. Anahtar, onu açan kişinin adına çalışır: panel yetkisini aşamaz, hesabı kapanınca durur, değişiklikleri sürümlerde onun adıyla görünür.

| İzin | Ne yapar |
| --- | --- |
| `content:read` | Sayfa, haber, içerik türü kaydı ve görselleri okur (taslaklar dahil) |
| `content:write` | Taslak oluşturur, değiştirir, çöpe taşır; görsel yükler |
| `content:publish` | Yayımlar, yayından kaldırır, yayındaki içeriği değiştirir |
| `settings:read` | Site ayarlarını okur; parolalar görünmez |
| `settings:draft` | Ayar taslağı yazar; yayımlamak panelde yapılır |

## Adresler

| İstek | İşlem |
| --- | --- |
| `GET /api/v1` | Site adı, dilleri ve anahtarın izinleri |
| `GET /api/v1/{pages\|articles\|entries}` | Liste. `status`, `search`, `page`, `per_page` (en çok 50) |
| `GET /api/v1/{pages\|articles\|entries}/{id}` | Bütün alanlar ve `version` |
| `POST /api/v1/{pages\|articles\|entries}` | Taslak oluşturur |
| `PATCH /api/v1/{pages\|articles\|entries}/{id}` | Yalnızca gönderilen alanları değiştirir |
| `POST …/{id}/publish`, `POST …/{id}/unpublish` | Yayımlar, yayından kaldırır |
| `DELETE …/{id}` | Çöpe taşır; panelden geri getirilir |
| `GET /api/v1/types` | İçerik türleri, özel alanları ve kategorileri |
| `GET /api/v1/media`, `POST /api/v1/media` | Görselleri listeler; `file` ve `alt_text` ile yükler |
| `GET /api/v1/settings`, `GET …/settings/{bölüm}` | Bölümler, alanlar, yayındaki değer ve taslak |
| `PATCH /api/v1/settings/{bölüm}` | `{"version": 3, "values": {"phone": "…"}}` ile taslak yazar |

### Güvenlik duvarı

Kimi hosting `PATCH` ve `DELETE` isteklerini 403 ile keser. O zaman `POST` gönderip asıl yöntemi adrese ekleyin: `POST /api/v1/pages/12?_method=PATCH`.

Metinler dil koduyla gönderilir:

```bash
curl https://www.ornek.org/api/v1/articles \
  -H "Authorization: Bearer $ANAHTAR" -H "Content-Type: application/json" \
  -d '{"title": {"tr": "Yeni atölye"}, "summary": {"tr": "Kayıtlar başladı."}, "body": {"tr": "<p>Metin</p>"}, "publish_at": "2026-05-04T09:00:00+03:00"}'
```

Alanlar: `title`, `slug`, `summary`, `body`, `languages`, `cover_id`, `seo_title`, `seo_description`, `noindex`; sayfalarda ayrıca `parent_id` (üst sayfanın numarası, ana düzey için `null`); haberlerde ayrıca `kind` (`news`, `announcement`), `category`, `author_name`, `author_title`, `publish_at`.

[İçerik türü](icerik-turleri.md) kayıtlarında (`entries`) ayrıca `content_type` (yeni kayıtta zorunlu, listede süzgeç), `categories`, `publish_at` ve `fields`. Alan adları `GET /api/v1/types` çıktısındadır; metin alanları dil koduyla, görseller medya numarasıyla, tekrarlanan gruplar satır listesiyle yazılır. Belge alanı yalnızca okunur:

```json
{"content_type": 1, "title": {"tr": "Liman"}, "categories": [3], "fields": {"alan_1": {"tr": "Mavi Liman"}, "alan_2": 1250, "gorsel_4": [18, 19]}}
```

## Bilinmesi gerekenler

- Değiştiren her istek, son okumada dönen `version` değerini ister. İçerik bu arada değiştiyse `409` döner; yeniden okuyun.
- `body` tek bir zengin metin bloğudur. Panelde birden çok blokla kurulmuş içerikte `body_editable` yanlıştır ve metin API ile değiştirilemez; başlık, özet, görsel gibi alanlar değiştirilebilir.
- Hatalar `{"message": "…"}` biçimindedir. `401` anahtar, `403` izin, `404` yok veya kapalı, `409` çakışma, `422` geçersiz alan, `429` sınır (`Retry-After` ile).
- Anahtar başına dakikalık sınır panelden ayarlanır (varsayılan 60). Aynı IP'den 10 dakikada 20 yanlış anahtar denemesi engellenir.
- Canlı ortamda yalnızca HTTPS kabul edilir. Tarayıcıdaki betiklerin başka sitelerden çağırmasına (CORS) izin yoktur; anahtarı ziyaretçiye giden koda yazmayın.
- Rol ve yetkiler, API ayarları ve gizli değerler API'ye kapalıdır.
