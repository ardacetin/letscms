<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Models\Page;
use App\Settings\ConsentServices;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;
use App\Settings\Settings;
use App\Site\Languages;
use App\Site\Site;

class Privacy extends Section
{
    /** Adı bunlarla başlayan çerez ölçüm veya reklam içindir; zorunlu sayılamaz. */
    private const TRACKERS = '/(^|[\s,])(_ga|_gid|_gat|_gcl|_fbp|_fbc|_hj|_clck|_clsk|_ttp|_pin_|ide\b|nid\b|fr\b|test_cookie|muid)|analytics|doubleclick|pixel|piksel|hotjar|clarity|tag manager/iu';

    public function __construct(private readonly Site $site) {}

    public function key(): string
    {
        return 'gizlilik';
    }

    public function title(): string
    {
        return __('Çerez tercihleri');
    }

    public function area(): PanelArea
    {
        return PanelArea::Privacy;
    }

    public function menuArea(): PanelArea
    {
        return PanelArea::Tools;
    }

    public function description(): string
    {
        return __('Çerez bildirimi, tercih penceresi, kategoriler ve çerez envanteri. Buradaki metinler başlangıç önerisidir; her site için hukuk danışmanınızla gözden geçirin. Sistem mevzuata uygunluk garantisi vermez.');
    }

    public static function preferenceCookie(Site $site): string
    {
        return 'tercih_'.str_replace('-', '_', $site->key());
    }

    protected function groups(): array
    {
        $page = fn (string $name, string $label) => Field::select($name, $label, fn () => ['' => 'Seçilmedi'] + Page::query()->with('translations')->orderBy('id')->get()
            ->mapWithKeys(fn (Page $page) => [(string) $page->id => (string) $page->title])->all())->siteOnly();
        $copy = fn (string $name, string $label, int $max = 40) => Field::text($name, $label, $max)->translatable()->default(Languages::copy("site.consent.$name"));

        return [
            'Bildirim' => [
                Field::toggle('enabled', 'Çerez bildirimini göster')->default(true)
                    ->note('Bildirim yalnızca izin isteyen bir servis açıkken görünür. Böyle bir servis yoksa ziyaretçiye gereksiz soru sorulmaz.'),
                Field::select('layout', 'Yerleşim', ['bant' => 'Alt bant', 'kose' => 'Köşe kartı', 'pencere' => 'Ortada tercih penceresi'])->default('bant'),
                Field::select('corner', 'Köşe', ['sol' => 'Sol alt', 'sag' => 'Sağ alt'])->default('sol')->showWhen('layout', 'kose'),
                Field::select('tone', 'Renk', ['acik' => 'Açık', 'koyu' => 'Koyu', 'marka' => 'Marka rengi'])->default('acik'),
                Field::toggle('show_logo', 'Logoyu göster'),
                Field::number('delay', 'Gösterim gecikmesi (saniye)', 0, 10)->default(0)->note('Gecikme boyunca da izin isteyen hiçbir servis yüklenmez.'),
            ],
            'Metinler' => [
                $copy('title', 'Başlık', 90),
                Field::textarea('text', 'Açıklama', 600, 4)->translatable()->default(Languages::copy('site.consent.text')),
                $copy('accept', 'Kabul düğmesi')->note('Üç düğme her zaman aynı boyda ve aynı görünüştedir. Reddetmeyi gizleyen bir ayar yoktur.'),
                $copy('reject', 'Ret düğmesi'),
                $copy('manage', 'Tercih düğmesi'),
                $copy('save', 'Seçimi kaydetme düğmesi'),
                $copy('preferences_title', 'Tercih penceresinin başlığı', 90),
                Field::textarea('preferences_text', 'Tercih penceresinin açıklaması', 600, 4)->translatable()->default(Languages::copy('site.consent.preferences_text')),
                $copy('link', 'Alt bilgideki bağlantı metni')->note('Bu bağlantı bütün sayfalarda durur ve kapatılamaz.'),
            ],
            'Politikalar ve süreler' => [
                $page('policy_page', 'Çerez politikası sayfası'),
                $page('privacy_page', 'Aydınlatma metni sayfası'),
                Field::text('policy_version', 'Politika sürümü', 20)->default('1')->rules('required', 'regex:/^[A-Za-z0-9.\-]+$/')
                    ->note('Değiştirildiğinde bütün ziyaretçilere yeniden sorulur.'),
                Field::number('consent_days', 'İznin geçerlilik süresi (gün)', 30, 365)->default(180)->rules('required'),
                Field::number('reject_days', 'Retten sonra yeniden sormama süresi (gün)', 30, 365)->default(180)->rules('required'),
                Field::number('record_days', 'Tercih kayıtlarının saklanma süresi (gün)', 30, 1825)->default(730)->rules('required')
                    ->note('Süresi dolan kayıtlar kendiliğinden silinir.'),
            ],
            'Kategoriler' => [
                Field::repeater('categories', 'Kategori', [
                    Field::text('name', 'Kategori adı', 60)->translatable(),
                    Field::text('slug', 'Kısa ad', 30)->rules('required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'distinct')
                        ->note('Servisler kategoriye bu adla bağlanır. "zorunlu" kategorisi silinemez ve ziyaretçiye sorulmaz.'),
                    Field::textarea('text', 'Açıklama', 400)->translatable(),
                    Field::text('basis', 'Hukuki dayanak', 160)->translatable()->note('Yayından önce gözden geçirin.'),
                ], 'name', 8)->trigger('Kategori ekle')->matchBy('slug')->default($this->defaultCategories()),
            ],
            'Çerez envanteri' => [
                Field::repeater('inventory', 'Çerez veya kayıt', [
                    Field::text('name', 'Servis adı', 80)->rules('required'),
                    Field::select('service', 'Bağlı servis', ['' => 'Sitenin kendisi veya başka bir servis'] + ConsentServices::LABELS),
                    Field::text('provider', 'Sağlayıcı', 120)->rules('required'),
                    Field::textarea('purpose', 'Amaç', 400, 2)->translatable(),
                    Field::select('category', 'Kategori', fn () => self::categoryNames()),
                    Field::toggle('tracking', 'Ölçüm, izleme veya reklam içindir'),
                    Field::text('cookie', 'Çerez veya kayıt adı', 160)->rules('required'),
                    Field::text('domain', 'Alan adı', 160),
                    Field::text('duration', 'Saklama süresi', 80)->translatable(),
                    Field::textarea('transfer', 'Aktarım açıklaması', 400, 2)->translatable()->note('Veri üçüncü tarafa veya yurt dışına gidiyorsa yazın.'),
                ], 'cookie', 60)->trigger('Satır ekle')->matchBy('cookie')->default($this->ownCookies())->siteOnly(),
            ],
            'Gözden geçirme' => [
                Field::toggle('reviewed', 'Kategoriler, hukuki dayanaklar, süreler ve metinler bu site için gözden geçirildi')->siteOnly()
                    ->note('İzin isteyen bir servis, bu işaret konmadan yayımlanamaz.'),
                Field::text('reviewed_by', 'Gözden geçiren ve tarih', 120)->siteOnly(),
            ],
        ];
    }

    private function defaultCategories(): array
    {
        $texts = fn (string $slug, string $part) => Languages::copy("site.consent.categories.$slug.$part");

        return array_map(fn (string $slug) => [
            'slug' => $slug, 'name' => $texts($slug, 'name'), 'text' => $texts($slug, 'text'), 'basis' => $texts($slug, 'basis'),
        ], [ConsentServices::REQUIRED, 'islevsel', 'analitik', 'pazarlama']);
    }

    /** Sitenin kendi kullandığı kayıtlar. */
    private function ownCookies(): array
    {
        $row = fn (string $cookie, string $purpose, string $duration, string $category = ConsentServices::REQUIRED) => [
            'service' => '', 'name' => 'Bu site', 'provider' => 'Bu site', 'category' => $category, 'cookie' => $cookie, 'domain' => 'Bu site', 'tracking' => false,
            'purpose' => Languages::copy("site.consent.own.$purpose"),
            'duration' => Languages::copy("site.consent.own.$duration"),
        ];

        return [
            $row((string) config('session.cookie'), 'session', 'two_hours'),
            $row('XSRF-TOKEN', 'security', 'two_hours'),
            $row(self::preferenceCookie($this->site), 'preference', 'preference_time'),
            $row('erisim_'.str_replace('-', '_', $this->site->key()), 'accessibility', 'accessibility_time'),
            $row('duyuru_'.str_replace('-', '_', $this->site->key()), 'announcement', 'announcement_time'),
        ];
    }

    /** Taslak varsa taslaktaki kategoriler: yeni kategori yayımlanmadan servise bağlanabilsin. */
    public static function categoryNames(): array
    {
        $settings = app(Settings::class);
        $rows = ($settings->draft('gizlilik') ?? $settings->live('gizlilik'))['categories'];

        return collect($rows)->mapWithKeys(fn (array $row) => [$row['slug'] => $row['name'][config('site.default_locale')] ?? $row['slug']])->all();
    }

    public static function optionalCategories(): array
    {
        return array_diff_key(self::categoryNames(), [ConsentServices::REQUIRED => 1]);
    }

    /** Bildirim ile açık servisler arasındaki çelişkiler; iki bölümde de aynı denetim çalışır. @return list<Problem> */
    public static function serviceProblems(array $privacy, array $integrations): array
    {
        $services = app(ConsentServices::class)->active($integrations);

        if ($services === []) {
            return [];
        }

        $names = implode(', ', array_column($services, 'label'));
        $problems = [];

        if (! $privacy['enabled']) {
            $problems[] = new Problem(
                __('Çerez bildirimi kapalıyken izin isteyen servisler açık kalamaz: :names.', ['names' => $names]),
                ['entegrasyonlar' => collect($services)->mapWithKeys(fn (array $service) => [$service['key'].'_enabled' => false])->all()],
                __('Bu servisleri de kapat'),
            );
        }

        if (! $privacy['reviewed']) {
            $problems[] = new Problem(__('İzin isteyen servisler (:names) için metinleri, dayanakları ve süreleri gözden geçirip Çerez tercihleri bölümündeki işareti koyun.', ['names' => $names]));
        }

        if (blank($privacy['policy_page'])) {
            $problems[] = new Problem(__('İzin isteyen servis açıkken çerez politikası sayfası seçili olmalı.'));
        }

        $known = array_column($privacy['categories'], 'slug');

        foreach ($services as $service) {
            if ($unknown = array_diff($service['categories'], $known)) {
                $problems[] = new Problem(__(':service artık var olmayan bir kategoriye bağlı: :unknown.', ['service' => $service['label'], 'unknown' => implode(', ', $unknown)]));
            }

            if (in_array(ConsentServices::REQUIRED, $service['categories'], true)) {
                $problems[] = new Problem(__(':service zorunlu kategoride olamaz.', ['service' => $service['label']]));
            }

            $rows = array_filter($privacy['inventory'], fn (array $row) => $row['service'] === $service['key']);

            if ($rows === []) {
                $problems[] = new Problem(
                    __(':service çerez envanterinde yok; ziyaretçi neye izin verdiğini göremez.', ['service' => $service['label']]),
                    ['gizlilik' => ['inventory' => [...$privacy['inventory'], ...ConsentServices::suggestedInventory($service['key'], $service['categories'][0] ?? 'pazarlama')]]],
                    __('Önerilen satırları envantere ekle'),
                );
            } elseif (array_diff(array_column($rows, 'category'), $service['categories'])) {
                $problems[] = new Problem(__(':service için envanterdeki kategori, servisin kategorisiyle aynı olmalı.', ['service' => $service['label']]));
            }
        }

        return $problems;
    }

    public function problems(array $content, callable $all): array
    {
        $slugs = array_column($content['categories'], 'slug');
        $problems = [];

        if (! in_array(ConsentServices::REQUIRED, $slugs, true)) {
            $problems[] = new Problem(__('"zorunlu" kısa adlı kategori silinemez.'));
        }

        foreach ($content['categories'] as $category) {
            if (collect([$category['name'], $category['text']])->contains(fn (array $text) => blank($text[config('site.default_locale')] ?? null))) {
                $problems[] = new Problem(__('":slug" kategorisinin adı ve açıklaması varsayılan dilde dolu olmalı.', ['slug' => $category['slug']]));
            }
        }

        foreach ($content['inventory'] as $row) {
            $tracks = $row['tracking'] || filled($row['service']) || preg_match(self::TRACKERS, "$row[name] $row[cookie]") === 1;

            if ($row['category'] === ConsentServices::REQUIRED && $tracks) {
                $problems[] = new Problem(__('":cookie" (:name) ölçüm veya izleme içindir; zorunlu kategoride olamaz.', ['cookie' => $row['cookie'], 'name' => $row['name']]));
            }

            if (! in_array($row['category'], $slugs, true)) {
                $problems[] = new Problem(__('":cookie" satırının kategorisi yok.', ['cookie' => $row['cookie']]));
            }
        }

        foreach (['title', 'text', 'accept', 'reject', 'manage', 'save', 'link'] as $name) {
            if (blank($content[$name][config('site.default_locale')] ?? null)) {
                $problems[] = new Problem(__('":name" varsayılan dilde boş bırakılamaz.', ['name' => $this->fields()[$name]->label]));
            }
        }

        return [...$problems, ...self::serviceProblems($content, $all('entegrasyonlar'))];
    }

    public function notices(array $content, callable $all): array
    {
        return $content['reviewed'] ? [] : [__('Metinler, hukuki dayanaklar ve süreler henüz bu site için gözden geçirilmedi.')];
    }
}
