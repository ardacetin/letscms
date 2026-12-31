<?php

namespace App\Library;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\DesignPreset;
use App\Settings\Sections\Appearance;
use App\Settings\Sections\Integrations;
use App\Settings\Settings;

/**
 * Kütüphane örneğinin giydiği görünüm: sitenin kendi ayarı, hazır ön ayar veya
 * adlandırılmış ayar grubu. Hepsi "Tema ayarları" bölümünün alanlarını taşır ve
 * siteyle aynı SiteDesign denetiminden geçer.
 */
final readonly class Look
{
    public const CURRENT = 'site';

    /** Bağlı olmayan servisleri de görebilmek için örnek adresler; form gönderimi kapalıdır. */
    private const SAMPLE_SERVICES = [
        'search_action' => 'https://arama.example.com', 'search_field' => 'q', 'newsletter_provider' => 'adres', 'newsletter_action' => 'https://bulten.example.com/kayit',
        'newsletter_field' => 'email', 'donation_url' => 'https://bagis.example.com',
    ];

    private const SAMPLE_CATEGORIES = ['kent' => 'Kent', 'deniz' => 'Deniz', 'kultur' => 'Kültür', 'ekonomi' => 'Ekonomi', 'spor' => 'Spor', 'gorus' => 'Görüş'];

    private function __construct(
        public string $key,
        public string $name,
        public string $description,
        public string $group,
        /** @var array<string, mixed> yalnızca bu görünümün değiştirdiği alanlar */
        public array $content,
        /** @var array<string, string> */
        public array $texts = [],
    ) {}

    /** @return array<string, self> */
    public static function all(): array
    {
        $looks = [self::CURRENT => new self(self::CURRENT, __('Bu sitenin taslağı'), __('Sitenin şu anki tema ayarları; varsa kaydedilmiş taslak.'), __('Site'), [])];

        foreach (require resource_path('library/hazir-gorunumler.php') as $key => $preset) {
            $looks[$key] = new self($key, __($preset['name']), __($preset['description']), __('Hazır ön ayarlar'), $preset['content']);
        }

        foreach (DesignPreset::query()->orderBy('name')->get() as $preset) {
            $looks['grup-'.$preset->id] = new self('grup-'.$preset->id, $preset->name, __('Bu sitede kaydedilen ayar grubu.'), __('Kaydedilen ayar grupları'), $preset->content);
        }

        // Kurgusal kimlikler yalnızca geliştirme ortamındadır; dağıtım paketinde dosyaları yoktur.
        foreach (app()->isProduction() ? [] : glob(base_path('tasarim-kutuphanesi/kimlikler/*.json')) as $file) {
            $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $key = 'kurgu-'.basename($file, '.json');
            $looks[$key] = new self($key, $data['name'], $data['description'], __('Kurgusal kimlikler (geliştirme)'), $data['content'], $data['texts']);
        }

        return $looks;
    }

    public static function find(mixed $key): self
    {
        return (is_string($key) ? self::all()[$key] ?? null : null) ?? abort(404);
    }

    public function isFictional(): bool
    {
        return str_starts_with($this->key, 'kurgu-');
    }

    /**
     * Uygulanınca taslağa yazılacak bütün alanlar.
     *
     * @param  array<string, string>  $chosen  aile => görünüm kimliği
     * @param  list<string>|null  $open  editöre açılacak görünümler
     * @param  bool  $colors  ön ayarın renkleri de alınsın mı
     */
    public function values(array $chosen = [], ?array $open = null, bool $colors = true): array
    {
        $settings = app(Settings::class);
        $own = array_filter($this->content, fn (string $name) => $colors || ! str_starts_with($name, 'color-'), ARRAY_FILTER_USE_KEY);
        $content = $own + ($settings->draft('gorunum') ?? $settings->live('gorunum'));

        foreach (Family::cases() as $family) {
            $field = $family->value.($family->chosenByEditor() ? '_default' : '');
            $content[$field] = $chosen[$family->value] ?? $content[$field];

            if ($family->chosenByEditor() && $open !== null) {
                $content[$family->value.'_allowed'] = array_values(array_filter($open, fn (string $id) => app(DesignRegistry::class)->find($family, $id) !== null));
            }

            if ($family->chosenByEditor() && ! in_array($content[$field], $content[$family->value.'_allowed'], true)) {
                $content[$family->value.'_allowed'][] = $content[$field];
            }
        }

        return $content;
    }

    /** @param array<string, string> $chosen */
    public function design(array $chosen = [], bool $services = true, bool $colors = true): SiteDesign
    {
        $settings = app(Settings::class);
        $own = $this->key === self::CURRENT;
        $categories = $own ? array_column($settings->live('icerik')['categories'], 'name', 'slug') : [];
        $categories = $categories ?: array_map(fn (string $label) => ['tr' => $label], self::SAMPLE_CATEGORIES);

        return new SiteDesign(
            app(DesignRegistry::class),
            app(Appearance::class)->design($this->values($chosen, colors: $colors)),
            $services ? Integrations::siteServices(($own ? array_filter($settings->live('entegrasyonlar')) : []) + self::SAMPLE_SERVICES) : [],
            array_map(fn (string $key, array $label) => ['key' => $key, 'label' => $label], array_keys($categories), $categories),
        );
    }
}
