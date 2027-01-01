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
        $operation = $this->all()[$name] ?? abort(404, __('Böyle bir işlem yok.'));

        // Ayar işlemleri bölümün kendi yetkisini ayrıca denetler.
        match ($operation->scope) {
            Scope::ReadContent => $this->access->require(Scope::ReadContent, PanelAction::View),
            Scope::WriteContent => $this->access->require(Scope::WriteContent, PanelAction::Edit),
            Scope::PublishContent => $this->access->require(Scope::PublishContent, PanelAction::Publish),
            default => abort_unless($this->access->key()->has($operation->scope), 403, __('Bu işlem için anahtarda ":scope" izni gerekir.', ['scope' => $operation->scope->value])),
        };

        return ($operation->run)($input);
    }

    /** @return list<Operation> */
    private function define(): array
    {
        $type = ['type' => ['type' => 'string', 'enum' => array_keys(ContentStore::TYPES), 'description' => __('pages: sayfalar, articles: haber ve duyurular, entries: panelde tanımlı içerik türlerinin kayıtları')]];
        $own = ['content_type' => ['type' => 'integer', 'description' => __('Yalnızca entries. list_types çıktısındaki tür numarası; yeni kayıtta zorunludur.')]];
        $item = $type + ['id' => ['type' => 'integer', 'description' => __('İçeriğin numarası')]];
        $version = ['version' => ['type' => 'integer', 'description' => __('Son okumada dönen version. İçerik bu arada değiştiyse işlem 409 ile durur.')]];
        $text = fn (string $description) => ['type' => 'object', 'description' => __(':description Dil koduyla, ör. {"tr": "..."}', ['description' => $description]), 'additionalProperties' => ['type' => ['string', 'null']]];
        $page = ['page' => ['type' => 'integer', 'minimum' => 1]];
        $fields = [
            'title' => $text(__('Başlık.')), 'slug' => $text(__('Adresin son bölümü; boşsa başlıktan üretilir.')), 'summary' => $text(__('Özet, en çok 300 karakter.')),
            'body' => $text(__('Gövde, HTML. İzin verilen etiketler: p, h2, h3, ul, ol, li, strong, em, a, br.')),
            'languages' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => __('Yayında olacak diller. Yeni içerikte boşsa başlığı yazılan diller.')],
            'cover_id' => ['type' => ['integer', 'null'], 'description' => __('Kapak görselinin medya numarası.')],
            'seo_title' => $text(__('Arama sonucu başlığı.')), 'seo_description' => $text(__('Arama sonucu açıklaması, 120-160 karakter.')),
            'noindex' => ['type' => 'boolean', 'description' => __('Arama motorlarında görünmesin.')],
            'parent_id' => ['type' => ['integer', 'null'], 'description' => __('Yalnızca pages. Üst sayfanın numarası; ana düzey için null.')],
            'kind' => ['type' => 'string', 'enum' => ['news', 'announcement'], 'description' => __('Yalnızca articles.')],
            'category' => ['type' => ['string', 'null'], 'description' => __('Yalnızca articles. Panelde tanımlı kategorinin kısa adı.')],
            'author_name' => ['type' => ['string', 'null'], 'description' => __('Yalnızca articles.')], 'author_title' => $text(__('Yalnızca articles. Yazarın görevi.')),
            'publish_at' => ['type' => ['string', 'null'], 'description' => __('Yalnızca articles ve entries. Yayın zamanı, ISO 8601. İleri tarihli içerik zamanı gelince görünür.')],
            'categories' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => __('Yalnızca entries. list_types çıktısındaki kategori numaraları.')],
            'fields' => ['type' => 'object', 'description' => __('Yalnızca entries. Özel alanlar: list_types çıktısındaki ad => değer. translatable alanlar dil koduyla, görseller medya numarasıyla yazılır.')],
        ];

        return [
            new Operation('get_site', __('Site bilgisi'), __('Sitenin adını, adresini, dillerini ve bu anahtarın izinlerini verir.'), Scope::ReadContent, fn () => [
                'name' => $this->settings->get('genel.name'), 'url' => $this->urls->absolute('/'), 'locales' => $this->site->locales(),
                'default_locale' => $this->site->defaultLocale(), 'scopes' => $this->access->key()->scopes,
            ]),
            new Operation('list_types', __('İçerik türleri'), __('Panelde tanımlı içerik türlerini (ör. Portfolyo), özel alanlarını ve kategorilerini listeler.'), Scope::ReadContent, fn () => $this->content->types()),
            new Operation('list_content', __('İçerikleri listele'), __('Sayfaları, haberleri veya bir içerik türünün kayıtlarını yeniden eskiye listeler, başlıkta arar.'), Scope::ReadContent, $this->content->list(...),
                $type + $own + ['status' => ['type' => 'string', 'enum' => ['published', 'draft']], 'search' => ['type' => 'string']] + $page + ['per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]], ['type']),
            new Operation('get_content', __('İçeriği oku'), __('Bir içeriğin bütün alanlarını verir. Değiştirmeden önce okuyup version değerini saklayın.'), Scope::ReadContent, $this->content->get(...), $item, ['type', 'id']),
            new Operation('create_content', __('Taslak oluştur'), __('Yeni sayfa, haber veya içerik türü kaydı taslağı oluşturur. Sitede görünmez; publish_content ile yayımlanır.'), Scope::WriteContent, $this->content->create(...), $type + $own + $fields, ['type', 'title']),
            new Operation('update_content', __('İçeriği değiştir'), __('Gönderilen alanları değiştirir, diğerleri kalır. Yayındaki içerikte değişiklik hemen sitede görünür ve content:publish izni ister.'), Scope::WriteContent, $this->content->update(...), $item + $version + $fields, ['type', 'id', 'version']),
            new Operation('publish_content', __('Yayımla'), __('İçeriği sitede yayımlar.'), Scope::PublishContent, fn (array $input) => $this->content->publish($input, true), $item + $version, ['type', 'id', 'version']),
            new Operation('unpublish_content', __('Yayından kaldır'), __('İçeriği siteden kaldırır; panelde taslak olarak kalır.'), Scope::PublishContent, fn (array $input) => $this->content->publish($input, false), $item + $version, ['type', 'id', 'version'], destructive: true),
            new Operation('delete_content', __('Çöpe taşı'), __('İçeriği çöpe taşır; panelden geri getirilebilir. Yayındaki içerik için content:publish izni ister.'), Scope::WriteContent, $this->content->delete(...), $item + $version, ['type', 'id', 'version'], destructive: true),
            new Operation('list_media', __('Görseller'), __('Medya kütüphanesindeki görselleri listeler. cover_id için id kullanılır.'), Scope::ReadContent, $this->content->media(...), ['search' => ['type' => 'string']] + $page),
            new Operation('list_settings', __('Ayar bölümleri'), __('Sitenin ayar bölümlerini listeler.'), Scope::ReadSettings, fn () => $this->settingsStore->list()),
            new Operation('get_settings', __('Ayarları oku'), __('Bir ayar bölümünün alanlarını, yayındaki değerlerini ve varsa taslağını verir.'), Scope::ReadSettings, $this->settingsStore->get(...), ['section' => ['type' => 'string']], ['section']),
            new Operation('draft_settings', __('Ayar taslağı yaz'), __('Verilen alanları bölümün taslağına yazar. Site değişmez; panelde bir yetkili publish_url adresinden yayımlar.'), Scope::DraftSettings, $this->settingsStore->draft(...),
                ['section' => ['type' => 'string']] + $version + ['values' => ['type' => 'object', 'description' => __('Alan adı => değer; biçim get_settings çıktısındaki gibidir.')]], ['section', 'version', 'values']),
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
