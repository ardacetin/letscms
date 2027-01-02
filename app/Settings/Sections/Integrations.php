<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Models\Page;
use App\Newsletter\Newsletter;
use App\Newsletter\Services\Mailchimp;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;
use App\Site\Languages;
use App\Site\Site;
use Closure;
use Illuminate\Database\Eloquent\Builder;

class Integrations extends Section
{
    public function __construct(private readonly Site $site) {}

    public function key(): string
    {
        return 'entegrasyonlar';
    }

    public function title(): string
    {
        return __('Bağlı servisler');
    }

    public function area(): PanelArea
    {
        return PanelArea::Integrations;
    }

    public function description(): string
    {
        return __('Yalnızca listedeki sağlayıcılar bağlanabilir; kod yapıştırılmaz. İzin isteyen servis, ziyaretçi kategorisine izin verene kadar yüklenmez.');
    }

    protected function siteDefaults(): array
    {
        $services = $this->site->section('services');

        return array_filter([
            'search_action' => $services['search']['action'] ?? null,
            'search_field' => $services['search']['field'] ?? null,
            'newsletter_provider' => isset($services['newsletter']['action']) ? 'adres' : null,
            'newsletter_action' => $services['newsletter']['action'] ?? null,
            'newsletter_field' => $services['newsletter']['field'] ?? null,
            'donation_url' => $services['donation']['url'] ?? null,
        ]);
    }

    /** Servis seçimi eklenmeden önce kaydedilen içerikte yalnızca dış kayıt adresi vardı. */
    public function complete(?array $content): array
    {
        if ($content !== null && ! isset($content['newsletter_provider'])) {
            $content['newsletter_provider'] = filled($content['newsletter_action'] ?? null) ? 'adres' : 'kapali';
        }

        return parent::complete($content);
    }

    protected function places(): array
    {
        return [
            'Google Analytics 4' => ['yok', 'Ziyaret ölçümü. Sayfada bir şey göstermez; ziyaretçi izin verince yüklenir.'],
            'Google Tag Manager' => ['yok', 'Etiketleri yöneten kapsayıcı. Sayfada bir şey göstermez; ziyaretçi izin verince yüklenir.'],
            'Meta Pixel' => ['yok', 'Facebook ve Instagram reklam ölçümü. Sayfada bir şey göstermez; ziyaretçi izin verince yüklenir.'],
            'YouTube' => ['icerik', 'Sayfalara eklenen YouTube videoları.'],
            'Google Maps' => ['icerik', 'İletişim sayfasındaki harita.'],
            'Bülten' => ['icerik alt', 'Alt bilgideki ve bazı açılış alanlarındaki e-posta kayıt kutusu.'],
            'Arama ve bağış' => ['ust', 'Üst menüdeki arama büyüteci ve bağış düğmesi.'],
        ];
    }

    protected function groups(): array
    {
        $category = fn (string $service, string $default) => Field::select($service.'_category', 'Çerez kategorisi', fn () => Privacy::optionalCategories())->default($default);
        $address = function (string $attribute, mixed $value, Closure $fail) {
            if (! preg_match('#^(https://[^\s"<>]+|/(?!/)[^\s"<>]*)$#', (string) $value)) {
                $fail(__('Adres https:// veya site içi yol için / ile başlamalı.'));
            }
        };

        return [
            'Google Analytics 4' => [
                Field::toggle('ga4_enabled', 'Ölçümü aç')->siteOnly(),
                Field::text('ga4_id', 'Ölçüm kimliği', 20)->siteOnly()->rules('regex:/^G-[A-Z0-9]{6,14}$/')->placeholder('G-XXXXXXXXXX'),
                $category('ga4', 'analitik'),
            ],
            'Google Tag Manager' => [
                Field::toggle('gtm_enabled', 'Kapsayıcıyı aç')->siteOnly(),
                Field::text('gtm_id', 'Kapsayıcı kimliği', 20)->siteOnly()->rules('regex:/^GTM-[A-Z0-9]{4,12}$/')->placeholder('GTM-XXXXXXX'),
                Field::choices('gtm_categories', 'Kapsayıcıdaki etiketlerin kategorileri', fn () => Privacy::optionalCategories())->default(['analitik', 'pazarlama'])
                    ->note('Kapsayıcı, işaretlenen kategorilerin tamamına izin verilmeden yüklenmez. İçindeki etiketleri panel göremez; doğru işaretlemek yöneticinin sorumluluğundadır.'),
            ],
            'Meta Pixel' => [
                Field::toggle('meta_enabled', 'Pikseli aç')->siteOnly(),
                Field::text('meta_id', 'Piksel kimliği', 20)->siteOnly()->rules('regex:/^[0-9]{10,20}$/'),
                $category('meta', 'pazarlama'),
            ],
            'YouTube' => [
                Field::toggle('youtube_enabled', 'Sayfalarda video oynatmaya izin ver')->siteOnly()
                    ->note('Video, "Metin ve görsel" bloğuna adresiyle eklenir. İzin verilene kadar kendi görseliniz ve bir açıklama görünür.'),
                $category('youtube', 'islevsel'),
            ],
            'Google Maps' => [
                Field::toggle('maps_enabled', 'İletişim sayfasında harita göster')->siteOnly(),
                Field::text('maps_id', 'Harita yerleştirme adresi', 1500)->siteOnly()->rules('regex:#^https://www\.google\.com/maps/embed\?pb=[A-Za-z0-9!%._:+\-]+$#')
                    ->placeholder('https://www.google.com/maps/embed?pb=')->note('Google Haritalar’da Paylaş, Harita yerleştir altındaki kodun içindeki adres.'),
                $category('maps', 'islevsel'),
            ],
            'Bülten' => [
                Field::select('newsletter_provider', 'Bülten servisi', ['kapali' => 'Kapalı', 'adres' => 'Dış kayıt adresi'] + Newsletter::NAMES)->siteOnly()->default('kapali')
                    ->note('Kapalıyken bülten alanı hiçbir görünümde çıkmaz. Mailchimp ve MailerLite kaydı bu sunucudan yapılır; ziyaretçinin tarayıcısı servise bağlanmaz ve adres sitede saklanmaz.'),
                Field::secret('mailchimp_key', 'Mailchimp API anahtarı')->showWhen('newsletter_provider', 'mailchimp')->rules('regex:'.Mailchimp::KEY)->placeholder('…-us21')
                    ->note('Mailchimp’te Account & billing > Extras > API keys sayfasından oluşturun.'),
                Field::text('mailchimp_list', 'Mailchimp hedef kitle kimliği (Audience ID)', 20)->siteOnly()->showWhen('newsletter_provider', 'mailchimp')->rules('regex:/^[a-z0-9]{6,20}$/i')
                    ->note('Anahtarı kaydettikten sonra Yayına hazırla sayfasındaki bağlantı denemesi, listelerinizi kimlikleriyle gösterir.'),
                Field::toggle('newsletter_confirm', 'Yeni kayıttan e-postayla onay iste')->default(true)->showWhen('newsletter_provider', 'mailchimp')
                    ->note('Mailchimp kişiye onay iletisi gönderir; bağlantıya basmayan listeye girmez. Kapatırsanız başkasının adresini yazan da listeye ekletebilir.'),
                Field::secret('mailerlite_key', 'MailerLite API anahtarı')->showWhen('newsletter_provider', 'mailerlite')
                    ->note('MailerLite’ta Integrations > API sayfasından oluşturun. E-postayla onayı MailerLite hesabınızda Subscribe settings altından açın; panel bunu değiştiremez.'),
                Field::text('mailerlite_list', 'MailerLite grup kimliği (Group ID)', 25)->siteOnly()->showWhen('newsletter_provider', 'mailerlite')->rules('regex:/^[0-9]+$/')
                    ->note('Boşsa kişi hiçbir gruba eklenmez. Bağlantı denemesi gruplarınızı kimlikleriyle gösterir.'),
                Field::textarea('newsletter_note', 'Kayıt düğmesinin altındaki bilgi notu', 300)->translatable()->default(Languages::copy('site.newsletter.note'))
                    ->note('Yalnızca Mailchimp ve MailerLite seçiliyken görünür.'),
                Field::text('newsletter_action', 'Bülten kayıt adresi', 500)->siteOnly()->showWhen('newsletter_provider', 'adres')->rules($address)->note('Ziyaretçinin e-postası, yalnızca forma basınca bu adrese gider.'),
                Field::text('newsletter_field', 'E-posta alanının adı', 40)->siteOnly()->showWhen('newsletter_provider', 'adres')->default('email')->rules('regex:/^[A-Za-z0-9_\-\[\]]+$/'),
            ],
            'Arama ve bağış' => [
                Field::toggle('search_own', 'Site içi aramayı aç')
                    ->note('Yayındaki sayfa, haber ve duyurularda arar. Taslaklar ve arama motorlarına kapatılan sayfalar sonuçlarda çıkmaz. Ziyaretçinin ne aradığı kaydedilmez.'),
                Field::toggle('search_link', 'Üst menüde arama bağlantısı göster')->default(true)->showWhen('search_own', true)
                    ->note('Büyüteç simgesi ve mobil menüdeki arama alanı. Arama odaklı üst menü ve açılış görünümleri aramayı bundan bağımsız gösterir.'),
                Field::text('search_action', 'Dış arama sayfası adresi', 500)->siteOnly()->showWhen('search_own', false)->rules($address)
                    ->note('Aramayı başka bir servis yapıyorsa yazın. Site içi arama kapalıyken bu alan da boşsa arama hiçbir görünümde çıkmaz.'),
                Field::text('search_field', 'Dış arama alanının adı', 40)->siteOnly()->showWhen('search_own', false)->default('q')->rules('regex:/^[A-Za-z0-9_\-\[\]]+$/'),
                Field::text('donation_url', 'Bağış sayfası adresi', 500)->siteOnly()->rules($address),
            ],
        ];
    }

    /** SiteDesign'ın okuduğu biçim. */
    public static function siteServices(array $content): array
    {
        return array_filter([
            'search' => match (true) {
                (bool) ($content['search_own'] ?? false) => ['action' => '/arama', 'field' => 'q', 'own' => '1'] + ($content['search_link'] ? ['link' => '1'] : []),
                filled($content['search_action']) => ['action' => $content['search_action'], 'field' => $content['search_field']],
                default => null,
            },
            'newsletter' => match (true) {
                Newsletter::connected($content) => ['action' => route('newsletter.send', [], false), 'field' => 'email', 'own' => '1'],
                $content['newsletter_provider'] === 'adres' && filled($content['newsletter_action']) => ['action' => $content['newsletter_action'], 'field' => $content['newsletter_field']],
                default => null,
            },
            'donation' => filled($content['donation_url']) ? ['url' => $content['donation_url']] : null,
        ]);
    }

    public function problems(array $content, callable $all): array
    {
        $problems = [];

        if ($content['search_own'] && $pages = $this->pagesOnSearchAddress()) {
            $problems[] = new Problem(__('Arama sonuçlarının adresini kullanan bir sayfa var: :pages. Önce o sayfanın adresini değiştirin.', ['pages' => implode(', ', $pages)]));
        }

        return [...$problems, ...Privacy::serviceProblems($all('gizlilik'), $content)];
    }

    /** @return list<string> */
    private function pagesOnSearchAddress(): array
    {
        return collect($this->site->locales())->flatMap(fn (string $locale) => Page::query()
            ->whereHas('slugs', fn (Builder $slugs) => $slugs->where(['locale' => $locale, 'active' => true, 'slug' => trans('site.search.base', [], $locale)]))
            ->get()->map(fn (Page $page) => $page->title.' (/'.trans('site.search.base', [], $locale).')'))->unique()->values()->all();
    }

    public function notices(array $content, callable $all): array
    {
        $missing = Newsletter::missing($content);

        return array_values(array_filter([
            ...Privacy::serviceNotices($all('gizlilik'), $content),
            $missing === null ? null : __('Bülten alanı sitede henüz görünmüyor. Eksik: :missing.', ['missing' => __($missing)]),
            $content['ga4_enabled'] && $content['gtm_enabled'] ? __('GTM kapsayıcısında da aynı GA4 kimliği varsa ziyaretler iki kez sayılır. Kapsayıcının içini panel denetleyemez.') : null,
            $content['gtm_enabled'] ? __('GTM içindeki etiketlerin hangi veriyi topladığı buradan doğrulanamaz; her etiketi çerez envanterine yazın.') : null,
        ]));
    }
}
