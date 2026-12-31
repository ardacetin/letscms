<?php

namespace App\Settings;

use App\Design\SiteDesign;
use App\Site\Site;
use App\Support\SiteUrls;
use Astrotomic\Translatable\Locales;
use Illuminate\Support\Facades\URL;

/** Panel ayarlarını Laravel ve Twill yapılandırmasına uygular. Her isteğin başında çalışır. */
class Runtime
{
    /** @var array<string, mixed> kurulumun panelden önceki değerleri */
    private array $base = [];

    public function __construct(private readonly Settings $settings, private readonly Site $site, private readonly MailTransport $mail) {}

    public function refresh(): void
    {
        $this->settings->reload();
        $this->apply();
    }

    public function apply(): void
    {
        $this->base += [
            'url' => config('app.url'),
            'from' => config('mail.from'),
        ];

        $general = $this->settings->section('genel');
        $this->site->useLocales($general['languages'], $general['default_locale']);

        config([
            'app.name' => $general['name'],
            'app.url' => $general['base_url'] ?? $this->base['url'],
            'site.default_locale' => $this->site->defaultLocale(),
            'site.timezone' => $general['timezone'],
            'translatable.locales' => $this->site->locales(),
            'translatable.fallback_locale' => $this->site->defaultLocale(),
            'twill.locale' => $general['panel_language'],
            'mail.from.address' => $this->settings->get('eposta.from_address') ?? $this->base['from']['address'],
            'mail.from.name' => $this->settings->get('eposta.from_name') ?? $general['name'],
        ]);

        $this->mail->apply();
        URL::forceScheme(str_starts_with((string) config('app.url'), 'https://') ? 'https' : null);

        // Dil listesini bir kez okuyup saklayan yardımcı da tazelenir; yoksa yeni dildeki metin kaydedilmez.
        foreach ([SiteDesign::class, SiteUrls::class, Locales::class, 'translatable.locales'] as $dependent) {
            app()->forgetInstance($dependent);
        }
    }
}
