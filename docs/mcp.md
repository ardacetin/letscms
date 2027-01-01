# MCP: yapay zekâ araçlarından site yönetimi

Claude Code, Cursor, VS Code gibi araçlar siteye bağlanıp sayfa ve haber okuyabilir, taslak yazabilir, izin verilirse yayımlayabilir. Varsayılan olarak kapalıdır.

## Açma

1. **Entegrasyonlar > API ve MCP erişimi** bölümünde "MCP açık" seçeneğini işaretleyip yayımlayın. API'nin açık olması gerekmez.
2. **Entegrasyonlar > API anahtarları** ekranında bu araç için ayrı bir anahtar açın. Yalnızca gereken izinleri verin; `content:publish` olmadan araç siteyi değiştiremez, taslak hazırlar.
3. Aracı bağlayın. Anahtar açılınca ekranda, içine anahtar yerleştirilmiş kopyalanabilir satırlar görünür (Claude Code komutu ve MCP ayar dosyası). Adres `https://<alan-adı>/api/mcp`, kimlik `Authorization: Bearer <anahtar>` başlığıdır. Anahtarı adrese yazmayın.

```bash
claude mcp add --transport http site https://www.ornek.org/api/mcp --header "Authorization: Bearer $ANAHTAR"
```

Cursor (`.cursor/mcp.json`) ve benzerleri:

```json
{"mcpServers": {"site": {"url": "https://www.ornek.org/api/mcp", "headers": {"Authorization": "Bearer ${env:SITE_ANAHTARI}"}}}}
```

## Araçlar

| Araç | İzin | İşlem |
| --- | --- | --- |
| `get_site`, `list_types`, `list_content`, `get_content`, `list_media` | `content:read` | Okur |
| `create_content`, `update_content`, `delete_content` | `content:write` | Taslak yazar, çöpe taşır |
| `publish_content`, `unpublish_content` | `content:publish` | Siteyi değiştirir |
| `list_settings`, `get_settings` | `settings:read` | Ayarları okur; parolalar görünmez |
| `draft_settings` | `settings:draft` | Ayar taslağı yazar; yayımlamak panelde yapılır |

Kurallar [API](api.md) ile aynıdır: `version` denetimi, panel yetkisi, istek sınırı, HTTPS. Araç yalnızca anahtarın izin verdiği işlemleri görür. Görsel yükleme MCP'de yoktur; API veya panel kullanılır.

## Teknik

- Streamable HTTP, durumsuz. Protokol 2026-07-28 ve `initialize` ile bağlanan 2025-11-25, 2025-06-18, 2025-03-26 istemcileri desteklenir.
- OAuth yoktur. Yalnızca OAuth ile bağlanan istemciler (ör. claude.ai sohbetindeki özel bağlayıcılar) bu uca bağlanamaz.
- Araç, sitedeki metinleri modele verir. Ziyaretçi yazısı bu metinlere girmez; yine de yayımlama izni verilen araçta her yayını siz onaylayın.
