<?php

namespace App\Tools;

use App\Models\Page;
use App\Settings\ConsentPolicy;
use App\Settings\ConsentServices;
use App\Settings\Sections\Privacy;
use App\Settings\Settings;
use App\Site\Site;
use App\Support\SiteUrls;
use Illuminate\Support\Collection;

/**
 * Çerez bildirimi ve tercih penceresinin verisi. Ziyaretçinin kararı HTML'e hiç
 * girmez: sayfa herkese aynı gelir, karar tarayıcıda çerezden okunur. Böylece bir
 * ziyaretçinin tercihi önbellek üzerinden başkasına geçemez.
 */
class Consent
{
    public function __construct(
        private readonly Settings $settings,
        private readonly ConsentServices $services,
        private readonly ConsentPolicy $policy,
        private readonly SiteUrls $urls,
        private readonly Site $site,
    ) {}

    /** Bildirim kapalı ve izin isteyen servis yoksa pencere ve betiği hiç yüklenmez. */
    private function active(): bool
    {
        return $this->settings->get('gizlilik.enabled') || $this->services->active() !== [];
    }

    /** @return list<array{label: string, url: string, active: bool, dialog?: string}> */
    public function link(): array
    {
        $policy = $this->page($this->settings->get('gizlilik.policy_page'));
        $label = $this->settings->textOrDefault('gizlilik.link') ?: __('site.consent.link');

        return match (true) {
            $this->active() => [['label' => $label, 'url' => $policy['url'] ?? '#cerez-tercihleri', 'active' => false, 'dialog' => 'cerez-tercihleri']],
            $policy !== null => [['label' => $policy['title'], 'url' => $policy['url'], 'active' => false]],
            default => [],
        };
    }

    /** Çerez politikası sayfasındaki tablo, tercih penceresiyle aynı envanterden üretilir. */
    public function tableFor(Page $page): array
    {
        $privacy = $this->settings->section('gizlilik');

        return (string) $page->id === (string) $privacy['policy_page'] ? $this->categories($privacy, $this->used()) : [];
    }

    /** @return array{categories: list<string>, names: string}|null servis kapalıysa null */
    public function embed(string $service): ?array
    {
        $active = $this->services->find($service);

        return $active === null ? null : [
            'categories' => $active['categories'],
            'names' => collect($this->categories($this->settings->section('gizlilik'), $active['categories']))->whereIn('slug', $active['categories'])->implode('name', ', '),
        ];
    }

    /** @return list<string> */
    private function used(): array
    {
        return array_values(array_unique(array_merge(...array_column($this->services->active(), 'categories'))));
    }

    /** @return array<string, mixed>|null */
    public function view(bool $preview): ?array
    {
        if (! $this->active() && ! $preview) {
            return null;
        }

        $privacy = $this->settings->section('gizlilik');
        $services = $this->services->active();

        $texts = collect(['title', 'text', 'accept', 'reject', 'manage', 'save', 'preferences_title', 'preferences_text', 'link'])
            ->mapWithKeys(fn (string $name) => [$name => $this->settings->textOrDefault("gizlilik.$name") ?: __("site.consent.$name")])->all();

        return [
            'texts' => $texts,
            'layout' => $privacy['layout'],
            'corner' => $privacy['corner'],
            'tone' => $privacy['tone'],
            'logo' => $privacy['show_logo'],
            'policy' => $this->page($privacy['policy_page']),
            'privacy' => $this->page($privacy['privacy_page']),
            'categories' => $this->categories($privacy, $this->used()),
            'asks' => $services !== [],
            // Önizlemede bildirim, açık servis olmasa da düzeni görülsün diye gösterilir.
            'banner' => $privacy['enabled'] && ($services !== [] || $preview),
            'config' => [
                'cookie' => Privacy::preferenceCookie($this->site),
                'version' => $this->policy->version(),
                'url' => route('consent.store', [], false),
                'locale' => app()->getLocale(),
                'delay' => $privacy['delay'],
                'rejectDays' => $privacy['reject_days'],
                'preview' => $preview,
                'services' => $preview ? [] : array_map(fn (array $service) => array_intersect_key($service, ['key' => 1, 'id' => 1, 'categories' => 1, 'cookies' => 1]), $services),
                'messages' => ['saved' => __('site.consent.saved'), 'failed' => __('site.consent.failed')],
            ],
        ];
    }

    /** Yalnızca kullanılan kategoriler sorulur; zorunlu kategori her zaman bilgi olarak durur. */
    private function categories(array $privacy, array $used): array
    {
        $local = fn (array $text) => ($text[app()->getLocale()] ?? '') ?: ($text[config('site.default_locale')] ?? '');

        $inventory = $this->inventory($privacy);

        return collect($privacy['categories'])
            ->filter(fn (array $category) => $category['slug'] === ConsentServices::REQUIRED || in_array($category['slug'], $used, true))
            ->map(fn (array $category) => [
                'slug' => $category['slug'],
                'required' => $category['slug'] === ConsentServices::REQUIRED,
                'name' => $local($category['name']) ?: $category['slug'],
                'text' => $local($category['text']),
                'basis' => $local($category['basis']),
                'inventory' => $inventory->where('category', $category['slug'])->map(fn (array $row) => [
                    'cookie' => $row['cookie'], 'provider' => implode(', ', array_unique(array_filter([$row['name'], $row['provider']]))),
                    'purpose' => $local($row['purpose']), 'duration' => $local($row['duration']), 'domain' => (string) $row['domain'], 'transfer' => $local($row['transfer']),
                ])->values()->all(),
            ])->values()->all();
    }

    /** Yüklenen her servisin satırı görünür: yönetici yazmadıysa hazır satır, kategorisi değiştiyse servisin kategorisinde. */
    private function inventory(array $privacy): Collection
    {
        $services = collect($this->services->active())->keyBy('key');
        $rows = collect($privacy['inventory'])->map(function (array $row) use ($services) {
            $categories = $services->get($row['service'])['categories'] ?? [$row['category']];

            return ['category' => in_array($row['category'], $categories, true) ? $row['category'] : $categories[0]] + $row;
        });

        return $rows->concat($services->except($rows->pluck('service')->filter()->all())
            ->flatMap(fn (array $service) => ConsentServices::suggestedInventory($service['key'], $service['categories'][0])));
    }

    private function page(mixed $id): ?array
    {
        $locale = app()->getLocale();
        $page = filled($id) ? Page::query()->published()->withActiveTranslations($locale)->with('slugs')->find($id) : null;
        $url = $page ? $this->urls->page($page, $locale) : null;

        return $url === null ? null : ['url' => $url, 'title' => (string) $page->title];
    }
}
