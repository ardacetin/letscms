<?php

namespace App\Settings;

use App\Site\Languages;

/** Ziyaretçi izni isteyen dış servislerin panelden açılanları. */
class ConsentServices
{
    public const REQUIRED = 'zorunlu';

    public const LABELS = [
        'ga4' => 'Google Analytics 4', 'gtm' => 'Google Tag Manager', 'meta' => 'Meta Pixel',
        'youtube' => 'YouTube', 'maps' => 'Google Maps',
    ];

    /** Geri çekilen izinde silinen birinci taraf çerezleri; "*" önek eşleşmesidir. */
    private const COOKIES = [
        'ga4' => ['_ga', '_ga_*', '_gid', '_gat*'],
        'gtm' => ['_ga', '_ga_*', '_gid', '_gat*', '_gcl_*', '_fbp', '_fbc'],
        'meta' => ['_fbp', '_fbc'],
        'youtube' => [],
        'maps' => [],
    ];

    public function __construct(private readonly Settings $settings) {}

    /**
     * Sitede yüklenen servisler. Açılmış ama bilgisi veya izin koşulu eksik olan servis kapalı sayılır.
     *
     * @return list<array{key: string, label: string, id: string, categories: list<string>, cookies: list<string>}>
     */
    public function active(?array $integrations = null, ?array $privacy = null): array
    {
        $privacy ??= $this->settings->section('gizlilik');

        return array_values(array_filter($this->opened($integrations), fn (array $service) => self::missing($service, $privacy) === []));
    }

    /** Servisin yüklenmesi için panelde tamamlanacaklar. @return list<string> */
    public static function missing(array $service, array $privacy): array
    {
        $known = array_diff(array_column($privacy['categories'], 'slug'), [self::REQUIRED]);

        return array_keys(array_filter([
            __('kimlik veya adres') => $service['id'] === '' && $service['key'] !== 'youtube',
            __('çerez kategorisi') => $service['categories'] === [] || array_diff($service['categories'], $known) !== [],
            __('Çerez tercihleri bölümünde açık çerez bildirimi') => ! $privacy['enabled'],
            __('Çerez tercihleri bölümünde çerez politikası sayfası') => blank($privacy['policy_page']),
            __('Çerez tercihleri bölümünde gözden geçirme işareti') => ! $privacy['reviewed'],
        ]));
    }

    /** Panelde açılan bütün servisler, eksiği olanlar dahil. */
    public function opened(?array $integrations = null): array
    {
        $values = $integrations ?? $this->settings->section('entegrasyonlar');
        $services = [];

        foreach (self::LABELS as $key => $label) {
            if (! $values[$key.'_enabled']) {
                continue;
            }

            $services[] = [
                'key' => $key,
                'label' => $label,
                'id' => (string) ($values[$key.'_id'] ?? ''),
                'categories' => $key === 'gtm' ? $values['gtm_categories'] : [$values[$key.'_category']],
                'cookies' => self::COOKIES[$key],
            ];
        }

        return $services;
    }

    /** @return array<string, mixed>|null */
    public function find(string $key): ?array
    {
        return collect($this->active())->firstWhere('key', $key);
    }

    /** Panelin çerez envanterine önerdiği satırlar. Yönetici denetleyip düzeltir. */
    public static function suggestedInventory(string $service, string $category): array
    {
        $text = fn (string $key) => Languages::copy("site.consent.services.$key");
        $row = fn (string $provider, string $cookie, string $domain, string $purpose, string $duration) => [
            'service' => $service, 'name' => self::LABELS[$service], 'provider' => $provider, 'category' => $category, 'cookie' => $cookie,
            'domain' => $domain, 'purpose' => $text($purpose), 'duration' => $text($duration), 'tracking' => true, 'transfer' => $text('transfer'),
        ];

        return match ($service) {
            'ga4' => [$row('Google Ireland Ltd.', '_ga', 'Bu site', 'ga', 'two_years'), $row('Google Ireland Ltd.', '_ga_*', 'Bu site', 'ga_state', 'two_years')],
            'gtm' => [$row('Google Ireland Ltd.', 'Kapsayıcıdaki etiketlere bağlı', 'Etiketlere bağlı', 'gtm', 'tag_time')],
            'meta' => [$row('Meta Platforms Ireland Ltd.', '_fbp', 'Bu site', 'meta', 'ninety_days')],
            'youtube' => [$row('Google Ireland Ltd.', 'Yerel depolama kayıtları', 'youtube-nocookie.com', 'youtube', 'provider_time')],
            'maps' => [$row('Google Ireland Ltd.', 'NID', 'google.com', 'maps', 'six_months')],
        };
    }
}
