<?php

namespace App\Settings;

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

    /** @return list<array{key: string, label: string, id: string, categories: list<string>, cookies: list<string>}> */
    public function active(?array $integrations = null): array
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
        $row = fn (string $provider, string $cookie, string $domain, array $purpose, array $duration) => [
            'service' => $service, 'name' => self::LABELS[$service], 'provider' => $provider, 'category' => $category, 'cookie' => $cookie,
            'domain' => $domain, 'purpose' => $purpose, 'duration' => $duration, 'tracking' => true,
            'transfer' => ['tr' => 'Veri yurt dışındaki sunuculara aktarılabilir. Aktarımın dayanağını yazın.', 'en' => 'Data may be transferred to servers abroad. State the legal basis of the transfer.'],
        ];

        return match ($service) {
            'ga4' => [
                $row('Google Ireland Ltd.', '_ga', 'Bu site', ['tr' => 'Tekil ziyaretçileri ayırt ederek sayfa kullanımını ölçer.', 'en' => 'Distinguishes visitors to measure page usage.'], ['tr' => '2 yıl', 'en' => '2 years']),
                $row('Google Ireland Ltd.', '_ga_*', 'Bu site', ['tr' => 'Oturum durumunu tutar.', 'en' => 'Keeps session state.'], ['tr' => '2 yıl', 'en' => '2 years']),
            ],
            'gtm' => [$row('Google Ireland Ltd.', 'Kapsayıcıdaki etiketlere bağlı', 'Etiketlere bağlı', ['tr' => 'Kapsayıcıdaki etiketleri yükler. Her etiketi ayrı satırda yazın.', 'en' => 'Loads the tags in the container.'], ['tr' => 'Etiketlere bağlı', 'en' => 'Depends on the tags'])],
            'meta' => [$row('Meta Platforms Ireland Ltd.', '_fbp', 'Bu site', ['tr' => 'Reklam gösterimini ve dönüşümü ölçer.', 'en' => 'Measures ad delivery and conversions.'], ['tr' => '90 gün', 'en' => '90 days'])],
            'youtube' => [$row('Google Ireland Ltd.', 'Yerel depolama kayıtları', 'youtube-nocookie.com', ['tr' => 'Sayfaya eklenen videoyu oynatır.', 'en' => 'Plays embedded videos.'], ['tr' => 'Sağlayıcı belirler', 'en' => 'Set by the provider'])],
            'maps' => [$row('Google Ireland Ltd.', 'NID', 'google.com', ['tr' => 'Etkileşimli haritayı gösterir.', 'en' => 'Shows the interactive map.'], ['tr' => '6 ay', 'en' => '6 months'])],
        };
    }
}
