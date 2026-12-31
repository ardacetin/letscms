<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;
use App\Site\Site;
use Closure;
use DateTimeZone;
use Illuminate\Support\Facades\File;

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
        return 'Genel ayarlar';
    }

    public function area(): PanelArea
    {
        return PanelArea::General;
    }

    public function description(): string
    {
        return 'Site adı, logo, diller, iletişim bilgileri ve bakım modu.';
    }

    protected function siteDefaults(): array
    {
        return [
            'name' => config('site.name'),
            'languages' => $this->site->installLocales(),
            'default_locale' => $this->site->installLocales()[0],
            'timezone' => config('app.timezone'),
        ];
    }

    protected function groups(): array
    {
        return [
            'Kurumsal kimlik' => [
                Field::text('name', 'Site adı', 120)->rules('required')->siteOnly(),
                Field::text('base_url', 'Temel URL')->siteOnly()->placeholder('https://www.ornek.org')
                    ->note('Arama motorları ve paylaşımlar için tam adres. Boşsa kurulumdaki adres geçerlidir: '.config('app.url').'. Alan adı bu siteye yönlenmiş olmalıdır.')
                    ->rules($this->ownHost(...)),
                Field::media('logo', 'Logo')->note('Saydam zeminli PNG veya WebP. Boş bırakılırsa site adı yazıyla görünür.'),
                Field::media('favicon', 'Site simgesi (favicon)', 1)->note('Kare PNG, en az 192 × 192 piksel.'),
            ],
            'Diller ve saat' => [
                Field::choices('languages', 'Sitede kullanılan diller', self::languages())->rules('required', 'min:1')
                    ->note('Kapatılan dilin içerikleri silinmez, sitede görünmez.'),
                Field::select('default_locale', 'Varsayılan dil', self::languages())->rules('required')
                    ->note('Bu dilin adreslerinde dil ön eki yoktur. Değiştirildiğinde eski adresler yeni adreslere yönlenir.'),
                Field::select('timezone', 'Saat dilimi', fn () => array_combine($zones = DateTimeZone::listIdentifiers(), $zones))->rules('required')
                    ->note('Sitede gösterilen tarih ve saatler için.'),
            ],
            'İletişim bilgileri' => [
                Field::text('email', 'E-posta')->siteOnly()->rules('email')->note('Sitede görünür. Form alıcıları Formlar ve e-posta bölümündedir.'),
                Field::text('phone', 'Telefon', 40)->siteOnly()->rules('regex:/^[0-9 +()\-]+$/'),
                Field::textarea('address', 'Adres')->siteOnly(),
                Field::text('map_url', 'Harita adresi', 500)->siteOnly()->rules('url:https')->placeholder('https://')
                    ->note('Yol tarifi bağlantısı. Boşsa yol tarifi düğmesi görünmez.'),
            ],
            'Sosyal hesaplar' => array_map(
                fn (string $label, string $key) => Field::text($key.'_url', $label, 255)->siteOnly()->rules('url:https')->placeholder('https://'),
                self::NETWORKS, array_keys(self::NETWORKS),
            ),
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
                    ->default(['tr' => 'Kısa bir bakım yapıyoruz', 'en' => 'We are doing some maintenance']),
                Field::textarea('maintenance_text', 'Erişim mesajı', 500)->translatable()
                    ->default(['tr' => 'Site kısa süre sonra yeniden açılacak.', 'en' => 'The site will be back shortly.']),
            ],
        ];
    }

    /** Arayüz metinleri hazır olan diller. @return array<string, string> */
    public static function languages(): array
    {
        return collect(File::directories(lang_path()))->map(basename(...))
            ->filter(fn (string $code) => is_file(lang_path("$code/site.php")))
            ->mapWithKeys(fn (string $code) => [$code => trans('site.language_name', [], $code)])
            ->sortKeysDesc()->all();
    }

    /** @return array<string, string> ağ adı => adres */
    public static function socialLinks(array $content): array
    {
        return collect(self::NETWORKS)->mapWithKeys(fn (string $label, string $key) => [$label => $content[$key.'_url'] ?? null])
            ->filter()->all();
    }

    public function problems(array $content, callable $all): array
    {
        return in_array($content['default_locale'], $content['languages'], true) ? [] : [
            new Problem('Varsayılan dil, sitede kullanılan diller arasında işaretli olmalı.', [
                'genel' => ['languages' => [...$content['languages'], $content['default_locale']]],
            ], 'Varsayılan dili de aç'),
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return $content['maintenance'] ? ['Bakım modu açık yayımlanacak: ziyaretçiler siteyi göremez.'] : [];
    }

    /** Başka bir alan adı yazılırsa arama motorları yanlış siteye gider. */
    private function ownHost(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = parse_url((string) $value);
        $plain = fn (?string $host) => preg_replace('/^www\./', '', strtolower((string) $host));
        $known = array_map($plain, [parse_url((string) config('app.url'), PHP_URL_HOST), app()->runningInConsole() ? null : request()->getHost()]);

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || isset($parts['path']) && trim($parts['path'], '/') !== '' || isset($parts['query'])) {
            $fail('Temel URL yalnızca alan adından oluşmalı. Ör. https://www.ornek.org');
        } elseif (! in_array($plain($parts['host'] ?? ''), $known, true)) {
            $fail('Temel URL bu kurulumun alan adıyla eşleşmiyor. Önce alan adını bu siteye yönlendirin, paneli yeni adresten açıp yeniden deneyin.');
        } elseif (app()->isProduction() && $parts['scheme'] !== 'https') {
            $fail('Temel URL https:// ile başlamalı.');
        }
    }
}
