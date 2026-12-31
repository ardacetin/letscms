<?php

namespace App\Newsletter;

use App\Newsletter\Services\Mailchimp;
use App\Newsletter\Services\MailerLite;
use App\Newsletter\Services\Service;
use App\Settings\Secrets;
use App\Settings\Settings;

/** Panelde seçilen bülten servisi (Bağlı servisler > Bülten). Kayıt sunucudan yapılır; ziyaretçinin tarayıcısı servise bağlanmaz. */
class Newsletter
{
    public const SERVICES = ['mailchimp' => Mailchimp::class, 'mailerlite' => MailerLite::class];

    public const NAMES = ['mailchimp' => 'Mailchimp', 'mailerlite' => 'MailerLite'];

    public function __construct(private readonly Settings $settings) {}

    /** Canlı olmayan kurulum gerçek kayıt göndermez. */
    public static function sendsReal(): bool
    {
        return app()->isProduction();
    }

    /** Önizlemede ve panelde form gösterilir ama gönderilemez. */
    public static function isPreview(): bool
    {
        return app(Settings::class)->isPreview() || request()->routeIs('twill.*');
    }

    public static function connected(array $content): bool
    {
        return isset(self::SERVICES[$content['newsletter_provider']]);
    }

    public function enabled(): bool
    {
        return self::connected($this->settings->live('entegrasyonlar'));
    }

    /** @param array<string, mixed> $content "Bağlı servisler" bölümünün içeriği */
    public static function service(string $service, array $content): Service
    {
        return new (self::SERVICES[$service])((string) Secrets::reveal($content[$service.'_key']));
    }

    /** @throws NewsletterException */
    public function subscribe(string $email, string $person = ''): void
    {
        $content = $this->settings->live('entegrasyonlar');
        $provider = $content['newsletter_provider'];

        if (self::sendsReal()) {
            self::service($provider, $content)->subscribe((string) $content[$provider.'_list'], $email, $person, app()->getLocale(), $content['newsletter_confirm']);
        }
    }
}
