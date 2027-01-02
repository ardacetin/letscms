<?php

namespace App\Settings\Sections;

use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Panel\PanelLanguage;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;
use App\Site\Languages;
use App\Site\Site;
use Closure;
use DateTimeZone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class General extends Section
{
    public const NETWORKS = [
        'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'x' => 'X', 'youtube' => 'YouTube',
    ];

    /** Üst menü ve alt bilgi görünümlerinin kullandığı, dile göre yazılan kısa metinler. */
    public const TEXTS = ['tagline', 'hours', 'imprint', 'signature', 'donation_text', 'newsletter_text'];

    public function __construct(private readonly Site $site) {}

    public function key(): string
    {
        return 'genel';
    }

    public function title(): string
    {
        return __('Genel ayarlar');
    }

    public function area(): PanelArea
    {
        return PanelArea::General;
    }

    public function description(): string
    {
        return __('Site adı, logo, diller, iletişim bilgileri ve bakım modu.');
    }

    protected function siteDefaults(): array
    {
        return [
            'name' => config('site.name'),
            'languages' => $this->site->installLocales(),
            'default_locale' => $this->site->installLocales()[0],
            'timezone' => 'Europe/Istanbul',
            'panel_language' => config('site.panel_language'),
        ];
    }

    protected function places(): array
    {
        return [
            'Kurumsal kimlik' => ['sekme ust', 'Ad ve logo üst menüde, site simgesi tarayıcı sekmesinde görünür.'],
            'Diller ve saat' => ['ust', 'Açık diller üst menüdeki dil seçiminde listelenir. Saat dilimi sitedeki ve paneldeki bütün tarihlere uygulanır.'],
            'İletişim bilgileri' => ['icerik alt', 'İletişim sayfasında ve alt bilgide görünür. Boş bırakılan satır sitede yer almaz.'],
            'Sosyal hesaplar' => ['ust alt', 'Seçili görünüme göre üst menüde veya alt bilgide bağlantı olur. Boş bırakılan hesap gösterilmez.'],
            'Üst menü ve alt bilgi metinleri' => ['ust alt', 'Üst menünün ve alt bilginin bazı görünümlerindeki kısa metinler. Boş bırakılan metin sitede görünmez.'],
            'Bakım modu' => ['pencere', 'Açıkken ziyaretçi bütün sayfalarda yalnızca bu mesajı görür; panele giriş yapanlar siteyi görür.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Kurumsal kimlik' => [
                Field::text('name', 'Site adı', 120)->rules('required')->siteOnly(),
                Field::text('base_url', 'Temel URL')->siteOnly()->placeholder('https://www.ornek.org')
                    ->note('Arama motorları ve paylaşımlar için tam adres. Boşsa kurulumdaki adres geçerlidir: :url. Alan adı bu siteye yönlenmiş olmalıdır.', ['url' => config('app.server_url')])
                    ->rules($this->ownHost(...)),
                Field::media('logo', 'Logo')->note('Saydam zeminli SVG, PNG veya WebP. Boş bırakılırsa site adı yazıyla görünür.'),
                Field::media('favicon', 'Site simgesi (favicon)', 1)->note('Kare SVG ya da en az 192 × 192 piksel PNG.'),
            ],
            'Diller ve saat' => [
                Field::choices('languages', 'Sitede kullanılan diller', Languages::available())->rules('required', 'min:1')
                    ->note('Kapatılan dilin içerikleri silinmez, sitede görünmez. Yeni açılan dilde düğme, form ve çerez metinleri hazır gelir; sayfa ve haberleri o dilde yazıp yayımlayın.'),
                Field::select('default_locale', 'Varsayılan dil', Languages::available())->rules('required')
                    ->note('Bu dilin adreslerinde dil ön eki yoktur. Değiştirildiğinde eski adresler yeni adreslere yönlenir.'),
                Field::select('timezone', 'Saat dilimi', fn () => array_combine($zones = DateTimeZone::listIdentifiers(), $zones))->rules('required')
                    ->note('Sitede gösterilen tarih ve saatler için.'),
                Field::select('panel_language', 'Panelin dili', PanelLanguage::NAMES)->rules('required')
                    ->note('Giriş ekranı, API iletileri ve kendi dilini seçmemiş kullanıcılar için. Her kullanıcı profilinden kendi dilini seçebilir.'),
            ],
            'İletişim bilgileri' => [
                Field::text('email', 'E-posta')->siteOnly()->rules('email')->note('Sitede görünür. Form alıcıları formun kendisinde yazılır.'),
                Field::text('phone', 'Telefon', 40)->siteOnly()->rules('regex:/^[0-9 +()\-]+$/'),
                Field::textarea('address', 'Adres')->siteOnly(),
                Field::text('map_url', 'Harita adresi', 500)->siteOnly()->rules('url:https')->placeholder('https://')
                    ->note('Yol tarifi bağlantısı. Boşsa yol tarifi düğmesi görünmez.'),
            ],
            'Sosyal hesaplar' => [
                ...array_map(
                    fn (string $label, string $key) => Field::text($key.'_url', $label, 255)->siteOnly()->rules('url:https')->placeholder('https://'),
                    self::NETWORKS, array_keys(self::NETWORKS),
                ),
                Field::select('social_style', 'Bağlantıların görünümü', ['name' => 'Yalnızca isim', 'logo' => 'Yalnızca logo', 'both' => 'Logo ve isim'])->default('name')
                    ->note('Üst menüde ve alt bilgide, hesapların göründüğü her yerde geçerlidir. Yalnızca logo seçilse de ekran okuyucu ismi okur.'),
                Field::select('social_color', 'Logoların rengi', ['mono' => 'Tek renk (siyah beyaz)', 'original' => 'Orijinal renk'])->default('mono')
                    ->note('Tek renk logo bulunduğu yerin yazı rengini alır: açık zeminde koyu, koyu zeminde açık. X’in kendi logosu zaten tek renktir.'),
            ],
            'Üst menü ve alt bilgi metinleri' => [
                Field::text('tagline', 'Kısa tanıtım', 120)->translatable()->siteOnly()->note('Logonun yakınında veya alt bilgide tek cümle.'),
                Field::text('signature', 'Kapanış cümlesi', 120)->translatable()->siteOnly()->note('Büyük tipografili alt bilgi kullanır.'),
                Field::textarea('donation_text', 'Bağış çağrısı metni', 240)->translatable()->siteOnly(),
                Field::textarea('newsletter_text', 'Bülten metni', 240)->translatable()->siteOnly(),
                Field::textarea('hours', 'Çalışma saatleri', 600, 6)->translatable()->siteOnly()->note('Her satıra bir gün yazın. Ör. Pazartesi: 09.00 - 18.00'),
                Field::textarea('imprint', 'Künye', 1200, 6)->translatable()->siteOnly()->note('Her satıra bir görev yazın. Ör. Yazı işleri müdürü: Ad Soyad'),
            ],
            'Bakım modu' => [
                Field::toggle('maintenance', 'Siteyi bakım moduna al')->siteOnly()
                    ->note('Ziyaretçiler yalnızca erişim mesajını görür. Panele giriş yapmış kullanıcılar siteyi görmeye devam eder.'),
                Field::text('maintenance_title', 'Erişim mesajının başlığı', 120)->translatable()
                    ->default(Languages::copy('site.maintenance.title')),
                Field::textarea('maintenance_text', 'Erişim mesajı', 500)->translatable()
                    ->default(Languages::copy('site.maintenance.text')),
            ],
        ];
    }

    /** @return array<string, string> ağ adı => adres */
    public static function socialLinks(array $content): array
    {
        return collect(self::NETWORKS)->mapWithKeys(fn (string $label, string $key) => [$label => $content[$key.'_url'] ?? null])
            ->filter()->all();
    }

    public function problems(array $content, callable $all): array
    {
        $problems = in_array($content['default_locale'], $content['languages'], true) ? [] : [
            new Problem(__('Varsayılan dil, sitede kullanılan diller arasında işaretli olmalı.'), [
                'genel' => ['languages' => [...$content['languages'], $content['default_locale']]],
            ], __('Varsayılan dili de aç')),
        ];

        // Dil ön eki, aynı adresli sayfayı görünmez yapar.
        $taken = DB::table('page_slugs')->where('active', true)->whereNull('deleted_at')->whereIn('slug', $content['languages'])->distinct()->pluck('slug');

        return [...$problems, ...$taken->map(fn (string $slug) => new Problem(__('Bir sayfanın adresi "/:slug". Bu adres artık dil ön eki olacak; önce sayfanın adresini değiştirin.', ['slug' => $slug])))->all()];
    }

    public function notices(array $content, callable $all): array
    {
        return $content['maintenance'] ? [__('Bakım modu açık yayımlanacak: ziyaretçiler siteyi göremez.')] : [];
    }

    /**
     * Yönetici yeni alan adını, paneli o adresten açarak tanıtır. Host başlığını istemci yazar; parola
     * sıfırlama bağlantısını yönlendirebileceği için başka kullanıcınınki sayılmaz.
     */
    private function openedHost(): ?string
    {
        $user = app()->runningInConsole() && ! app()->runningUnitTests() ? null : Auth::guard('twill_users')->user();

        return $user?->can('panel', [PanelArea::Administration, PanelAction::Edit]) ? request()->getHost() : null;
    }

    /** Başka bir alan adı yazılırsa arama motorları yanlış siteye gider. */
    private function ownHost(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = parse_url((string) $value);
        $plain = fn (?string $host) => preg_replace('/^www\./', '', strtolower((string) $host));
        $known = array_map($plain, [parse_url((string) config('app.url'), PHP_URL_HOST), parse_url((string) config('app.server_url'), PHP_URL_HOST), $this->openedHost()]);

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || isset($parts['path']) && trim($parts['path'], '/') !== '' || isset($parts['query'])) {
            $fail(__('Temel URL yalnızca alan adından oluşmalı. Ör. https://www.ornek.org'));
        } elseif (! in_array($plain($parts['host'] ?? ''), $known, true)) {
            $fail(__('Temel URL bu kurulumun alan adıyla eşleşmiyor. Önce alan adını bu siteye yönlendirin, paneli yeni adresten açıp yeniden deneyin.'));
        } elseif (app()->isProduction() && $parts['scheme'] !== 'https') {
            $fail(__('Temel URL https:// ile başlamalı.'));
        }
    }
}
