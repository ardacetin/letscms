<?php

namespace App\Settings\Sections;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\ThemeDefaults;
use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;
use App\Site\Site;
use App\Support\Contrast;

class Appearance extends Section
{
    public const COLORS = [
        'color-paper' => 'Sayfa zemini', 'color-ink' => 'Yazı', 'color-muted' => 'İkincil yazı', 'color-line' => 'Çizgiler',
        'color-tint' => 'Açık bant zemini', 'color-brand' => 'Marka zemini', 'color-on-brand' => 'Marka zemini üzerindeki yazı',
        'color-accent' => 'Vurgu ve düğme', 'color-on-accent' => 'Vurgu üzerindeki yazı',
        'color-cat-1' => '1. haber kategorisi', 'color-cat-2' => '2. haber kategorisi', 'color-cat-3' => '3. haber kategorisi',
        'color-cat-4' => '4. haber kategorisi', 'color-cat-5' => '5. haber kategorisi', 'color-cat-6' => '6. haber kategorisi',
        'color-on-cat' => 'Kategori üzerindeki yazı',
    ];

    /** Yazı ve zemin olarak birlikte kullanılan renkler; WCAG AA en az 4,5:1 ister. */
    private const PAIRS = [
        ['color-ink', 'color-paper'], ['color-ink', 'color-tint'], ['color-muted', 'color-paper'], ['color-muted', 'color-tint'],
        ['color-brand', 'color-paper'], ['color-brand', 'color-tint'], ['color-on-brand', 'color-brand'], ['color-on-accent', 'color-accent'],
        ...self::CATEGORY_PAIRS,
    ];

    private const CATEGORY_PAIRS = [
        ['color-on-cat', 'color-cat-1'], ['color-on-cat', 'color-cat-2'], ['color-on-cat', 'color-cat-3'],
        ['color-on-cat', 'color-cat-4'], ['color-on-cat', 'color-cat-5'], ['color-on-cat', 'color-cat-6'],
        ['color-cat-1', 'color-paper'], ['color-cat-2', 'color-paper'], ['color-cat-3', 'color-paper'],
        ['color-cat-4', 'color-paper'], ['color-cat-5', 'color-paper'], ['color-cat-6', 'color-paper'],
        ['color-cat-1', 'color-tint'], ['color-cat-2', 'color-tint'], ['color-cat-3', 'color-tint'],
        ['color-cat-4', 'color-tint'], ['color-cat-5', 'color-tint'], ['color-cat-6', 'color-tint'],
    ];

    public function __construct(
        private readonly Site $site,
        private readonly DesignRegistry $registry,
        private readonly ThemeDefaults $theme,
    ) {}

    public function key(): string
    {
        return 'gorunum';
    }

    public function title(): string
    {
        return __('Tema ayarları');
    }

    public function area(): PanelArea
    {
        return PanelArea::Appearance;
    }

    public function description(): string
    {
        return __('Üst menü, alt bilgi, editörün seçebileceği görünümler, renkler, yazı tipleri ve ölçüler. Görünümleri örnek içerikle incelemek için Tasarım kütüphanesini açın.');
    }

    protected function siteDefaults(): array
    {
        $design = $this->site->section('design');
        $defaults = $design['options'] ?? [];

        foreach (Family::cases() as $family) {
            $value = $design[$family->value] ?? null;

            if ($family->chosenByEditor()) {
                $defaults[$family->value.'_default'] = $value['default'] ?? null;
                $defaults[$family->value.'_allowed'] = $value['allowed'] ?? null;
            } else {
                $defaults[$family->value] = $value;
            }
        }

        return array_filter($defaults, fn (mixed $value) => $value !== null);
    }

    protected function places(): array
    {
        return [
            'Üst menü ve alt bilgi' => ['ust alt', 'Her sayfanın en üstündeki ve en altındaki bölümün görünümü.'],
            'Açılış alanı ve haber görünümleri' => ['acilis icerik', 'Sayfa başındaki büyük alanın ve haber listesindeki kartların görünümü.'],
            'Renk paleti' => ['hepsi', 'Bütün sayfalarda kullanılan renkler. Boş bırakılan renk temanın rengine döner.'],
            'Yazı tipleri' => ['hepsi', 'Bütün sayfalardaki başlıkların ve metinlerin yazı tipi.'],
            'Ölçüler, boşluklar ve köşeler' => ['hepsi', 'Bütün sayfalardaki yazı boyutu, boşluk ve köşe yuvarlaklığı.'],
        ];
    }

    protected function groups(): array
    {
        $names = fn (Family $family) => array_column($this->registry->family($family), 'name');
        $options = fn (Family $family) => array_combine(array_keys($this->registry->family($family)), $names($family));
        $safe = $this->registry->safeDefault(...);

        return [
            'Üst menü ve alt bilgi' => [
                Field::select('header', 'Üst menü görünümü', $options(Family::Header))->default($safe(Family::Header)),
                Field::toggle('sticky_header', 'Üst menü kaydırırken ekranda kalsın'),
                Field::select('mobile_menu', 'Mobil menünün açılışı', ['panel' => 'Logo satırının altına açılan liste', 'tam-ekran' => 'Bütün ekranı kaplayan liste'])
                    ->default('panel')->note('Tam ekran menü görünümünde menü her genişlikte tam ekrandır.'),
                Field::select('mobile_button', 'Mobil menü düğmesi', ['ikisi' => 'Simge ve metin', 'metin' => 'Yalnızca metin', 'simge' => 'Yalnızca simge'])->default('ikisi'),
                Field::select('footer', 'Alt bilgi görünümü', $options(Family::Footer))->default($safe(Family::Footer)),
            ],
            'Açılış alanı ve haber görünümleri' => [
                Field::select('hero_default', 'Varsayılan açılış alanı', $options(Family::Hero))->default($safe(Family::Hero))
                    ->note('Blokta "Site varsayılanı" seçiliyse bu görünüm kullanılır.'),
                Field::choices('hero_allowed', 'Editöre açık açılış alanları', $options(Family::Hero))->default(array_keys($options(Family::Hero)))
                    ->note('Kapatılan görünümü kullanan blok, içeriği korunarak varsayılana döner.'),
                Field::select('card_default', 'Varsayılan haber görünümü', $options(Family::Card))->default($safe(Family::Card)),
                Field::choices('card_allowed', 'Editöre açık haber görünümleri', $options(Family::Card))->default(array_keys($options(Family::Card))),
            ],
            'Renk paleti' => [
                ...collect(self::COLORS)->map(fn (string $label, string $name) => Field::color($name, $label)->default($this->theme->color($name)))->values()->all(),
                Field::color('color-focus', 'Odak çizgisi')->default($this->theme->color('color-focus'))
                    ->note('Boşsa bulunduğu yerin yazı rengini alır; her zeminde görünmesi için önerilen budur.'),
            ],
            'Yazı tipleri' => [
                $this->font('font_display', 'Başlık yazı tipi', 'font-display'),
                $this->font('font_body', 'Metin yazı tipi', 'font-body'),
            ],
            'Ölçüler, boşluklar ve köşeler' => collect(config('designs.scales'))->map(fn (array $scale, string $name) => Field::select(
                $name, $scale['label'], ['tema' => 'Temanın önerisi'] + array_map(fn (array $option) => $option[0], $scale['options']),
            )->default('tema'))->values()->all(),
        ];
    }

    private function font(string $name, string $label, string $token): Field
    {
        $current = trim(explode(',', (string) $this->theme->get($token))[0], " '\"");
        $current = str_starts_with($current, 'system-ui') ? __('cihazın yazı tipi') : str_replace(' Variable', '', $current);

        return Field::select($name, $label, fn () => ['tema' => __('Temanın yazı tipi (:current)', ['current' => $current])] + config('designs.font_names'))->default('tema')
            ->note(__('Dosyalar bu sunucudan gelir; ziyaretçi yazı tipi için dış hizmete bağlanmaz.'));
    }

    /** Panel değerlerini SiteDesign'ın okuduğu biçime çevirir. */
    public function design(array $content): array
    {
        $tokens = [];

        foreach ([...array_keys(self::COLORS), 'color-focus'] as $name) {
            // Temayla aynı olan renk yazılmaz; sayfa yalnızca gerçek değişiklikleri taşır.
            if (filled($content[$name] ?? null) && $content[$name] !== $this->theme->color($name)) {
                $tokens[$name] = $content[$name];
            }
        }

        foreach (['font_display' => 'font-display', 'font_body' => 'font-body'] as $field => $token) {
            if (($content[$field] ?? 'tema') !== 'tema') {
                $tokens[$token] = $content[$field];
            }
        }

        if (isset($tokens['font-display'])) {
            $tokens['fit-ratio'] = config('designs.fit.'.$tokens['font-display'], 0.6);
        }

        foreach (config('designs.scales') as $name => $scale) {
            $tokens += $scale['options'][$content[$name] ?? 'tema'][1] ?? [];
        }

        return [
            'header' => $content['header'],
            'footer' => $content['footer'],
            'hero' => ['default' => $content['hero_default'], 'allowed' => $content['hero_allowed']],
            'card' => ['default' => $content['card_default'], 'allowed' => $content['card_allowed']],
            'options' => array_intersect_key($content, ['sticky_header' => 1, 'mobile_menu' => 1, 'mobile_button' => 1]),
            'tokens' => $tokens,
        ];
    }

    public function problems(array $content, callable $all): array
    {
        $problems = [];
        $names = array_map(__(...), self::COLORS) + ['color-focus' => __('Odak çizgisi')];

        foreach (self::PAIRS as [$text, $ground]) {
            $this->check($problems, $content, $names, $text, $ground, 4.5);
        }

        if (filled($content['color-focus'])) {
            foreach (['color-paper', 'color-tint', 'color-brand'] as $ground) {
                $this->check($problems, $content, $names, 'color-focus', $ground, 3);
            }
        }

        return $problems;
    }

    private function check(array &$problems, array $content, array $names, string $text, string $ground, float $needed): void
    {
        $ratio = Contrast::ratio($content[$text], $content[$ground]);

        if ($ratio < $needed) {
            $format = fn (float $value) => number_format(floor($value * 100) / 100, 2, ',', '.');
            $problems[] = new Problem(__('":text" ile ":ground" arasındaki kontrast :ratio:1. Okunabilmesi için en az :needed:1 olmalı.', ['text' => $names[$text], 'ground' => $names[$ground], 'ratio' => $format($ratio), 'needed' => $format($needed)]));
        }
    }
}
