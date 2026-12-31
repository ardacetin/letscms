<?php

namespace App\Api;

use App\Enums\PanelAction;
use App\Models\ApiKey;
use App\Settings\Settings;
use App\Site\Site;
use App\Support\SiteUrls;
use Illuminate\Support\Arr;

/** API'nin bütün işlemlerinin tek listesi. Yeni işlem buraya eklenir; REST yolu routes/api.php içindedir. */
class Operations
{
    /** @var array<string, Operation>|null */
    private ?array $all = null;

    public function __construct(
        private readonly ContentStore $content,
        private readonly SettingsStore $settingsStore,
        private readonly Access $access,
        private readonly Settings $settings,
        private readonly Site $site,
        private readonly SiteUrls $urls,
    ) {}

    /** @return array<string, Operation> */
    public function all(): array
    {
        return $this->all ??= collect($this->define())->keyBy(fn (Operation $operation) => $operation->name)->all();
    }

    /** @return array<string, Operation> anahtarın kapsamındaki işlemler */
    public function for(ApiKey $key): array
    {
        return array_filter($this->all(), fn (Operation $operation) => $key->has($operation->scope));
    }

    public function run(string $name, array $input): array
    {
        $operation = $this->all()[$name] ?? abort(404, 'Böyle bir işlem yok.');

        // Ayar işlemleri bölümün kendi yetkisini ayrıca denetler.
        match ($operation->scope) {
            Scope::ReadContent => $this->access->require(Scope::ReadContent, PanelAction::View),
            Scope::WriteContent => $this->access->require(Scope::WriteContent, PanelAction::Edit),
            Scope::PublishContent => $this->access->require(Scope::PublishContent, PanelAction::Publish),
            default => abort_unless($this->access->key()->has($operation->scope), 403, "Bu işlem için anahtarda \"{$operation->scope->value}\" izni gerekir."),
        };

        return ($operation->run)($input);
    }

    /** @return list<Operation> */
    private function define(): array
    {
        $type = ['type' => ['type' => 'string', 'enum' => array_keys(ContentStore::TYPES), 'description' => 'pages: sayfalar, articles: haber ve duyurular']];
        $item = $type + ['id' => ['type' => 'integer', 'description' => 'İçeriğin numarası']];
        $version = ['version' => ['type' => 'integer', 'description' => 'Son okumada dönen version. İçerik bu arada değiştiyse işlem 409 ile durur.']];
        $text = fn (string $description) => ['type' => 'object', 'description' => $description.' Dil koduyla, ör. {"tr": "..."}', 'additionalProperties' => ['type' => ['string', 'null']]];
        $page = ['page' => ['type' => 'integer', 'minimum' => 1]];
        $fields = [
            'title' => $text('Başlık.'), 'slug' => $text('Adresin son bölümü; boşsa başlıktan üretilir.'), 'summary' => $text('Özet, en çok 300 karakter.'),
            'body' => $text('Gövde, HTML. İzin verilen etiketler: p, h2, h3, ul, ol, li, strong, em, a, br.'),
            'languages' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Yayında olacak diller. Yeni içerikte boşsa başlığı yazılan diller.'],
            'cover_id' => ['type' => ['integer', 'null'], 'description' => 'Kapak görselinin medya numarası.'],
            'seo_title' => $text('Arama sonucu başlığı.'), 'seo_description' => $text('Arama sonucu açıklaması, 120-160 karakter.'),
            'noindex' => ['type' => 'boolean', 'description' => 'Arama motorlarında görünmesin.'],
            'kind' => ['type' => 'string', 'enum' => ['news', 'announcement'], 'description' => 'Yalnızca articles.'],
            'category' => ['type' => ['string', 'null'], 'description' => 'Yalnızca articles. Panelde tanımlı kategorinin kısa adı.'],
            'author_name' => ['type' => ['string', 'null'], 'description' => 'Yalnızca articles.'], 'author_title' => $text('Yalnızca articles. Yazarın görevi.'),
            'publish_at' => ['type' => ['string', 'null'], 'description' => 'Yalnızca articles. Yayın zamanı, ISO 8601. İleri tarihli haber zamanı gelince görünür.'],
        ];

        return [
            new Operation('get_site', 'Site bilgisi', 'Sitenin adını, adresini, dillerini ve bu anahtarın izinlerini verir.', Scope::ReadContent, fn () => [
                'name' => $this->settings->get('genel.name'), 'url' => $this->urls->absolute('/'), 'locales' => $this->site->locales(),
                'default_locale' => $this->site->defaultLocale(), 'scopes' => $this->access->key()->scopes,
            ]),
            new Operation('list_content', 'İçerik listesi', 'Sayfaları veya haberleri yeniden eskiye listeler, başlıkta arar.', Scope::ReadContent, $this->content->list(...),
                $type + ['status' => ['type' => 'string', 'enum' => ['published', 'draft']], 'search' => ['type' => 'string']] + $page + ['per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]], ['type']),
            new Operation('get_content', 'İçeriği oku', 'Bir sayfanın veya haberin bütün alanlarını verir. Değiştirmeden önce okuyup version değerini saklayın.', Scope::ReadContent, $this->content->get(...), $item, ['type', 'id']),
            new Operation('create_content', 'Taslak oluştur', 'Yeni sayfa veya haber taslağı oluşturur. Sitede görünmez; publish_content ile yayımlanır.', Scope::WriteContent, $this->content->create(...), $type + $fields, ['type', 'title']),
            new Operation('update_content', 'İçeriği değiştir', 'Gönderilen alanları değiştirir, diğerleri kalır. Yayındaki içerikte değişiklik hemen sitede görünür ve content:publish izni ister.', Scope::WriteContent, $this->content->update(...), $item + $version + $fields, ['type', 'id', 'version']),
            new Operation('publish_content', 'Yayımla', 'İçeriği sitede yayımlar.', Scope::PublishContent, fn (array $input) => $this->content->publish($input, true), $item + $version, ['type', 'id', 'version']),
            new Operation('unpublish_content', 'Yayından kaldır', 'İçeriği siteden kaldırır; panelde taslak olarak kalır.', Scope::PublishContent, fn (array $input) => $this->content->publish($input, false), $item + $version, ['type', 'id', 'version'], destructive: true),
            new Operation('delete_content', 'Çöpe taşı', 'İçeriği çöpe taşır; panelden geri getirilebilir. Yayındaki içerik için content:publish izni ister.', Scope::WriteContent, $this->content->delete(...), $item + $version, ['type', 'id', 'version'], destructive: true),
            new Operation('list_media', 'Görseller', 'Medya kütüphanesindeki görselleri listeler. cover_id için id kullanılır.', Scope::ReadContent, $this->content->media(...), ['search' => ['type' => 'string']] + $page),
            new Operation('list_settings', 'Ayar bölümleri', 'Sitenin ayar bölümlerini listeler.', Scope::ReadSettings, fn () => $this->settingsStore->list()),
            new Operation('get_settings', 'Ayarları oku', 'Bir ayar bölümünün alanlarını, yayındaki değerlerini ve varsa taslağını verir.', Scope::ReadSettings, $this->settingsStore->get(...), ['section' => ['type' => 'string']], ['section']),
            new Operation('draft_settings', 'Ayar taslağı yaz', 'Verilen alanları bölümün taslağına yazar. Site değişmez; panelde bir yetkili publish_url adresinden yayımlar.', Scope::DraftSettings, $this->settingsStore->draft(...),
                ['section' => ['type' => 'string']] + $version + ['values' => ['type' => 'object', 'description' => 'Alan adı => değer; biçim get_settings çıktısındaki gibidir.']], ['section', 'version', 'values']),
        ];
    }

    /** @return array<string, mixed> JSON Schema */
    public static function schema(Operation $operation): array
    {
        return Arr::whereNotNull([
            'type' => 'object',
            'properties' => $operation->input === [] ? null : $operation->input,
            'required' => $operation->required === [] ? null : $operation->required,
            'additionalProperties' => false,
        ]);
    }
}
