<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\MailTransport;
use App\Settings\Secrets;
use App\Settings\Section;
use App\Site\Languages;

class Mail extends Section
{
    /** AWS'nin SES v2 adresi yayımladığı bölgeler. */
    private const SES_REGIONS = [
        'us-east-1' => 'ABD Doğu (Virginia) us-east-1',
        'us-east-2' => 'ABD Doğu (Ohio) us-east-2',
        'us-west-1' => 'ABD Batı (Kaliforniya) us-west-1',
        'us-west-2' => 'ABD Batı (Oregon) us-west-2',
        'ca-central-1' => 'Kanada (Merkez) ca-central-1',
        'eu-central-1' => 'Avrupa (Frankfurt) eu-central-1',
        'eu-west-1' => 'Avrupa (İrlanda) eu-west-1',
        'eu-west-2' => 'Avrupa (Londra) eu-west-2',
        'eu-west-3' => 'Avrupa (Paris) eu-west-3',
        'eu-north-1' => 'Avrupa (Stockholm) eu-north-1',
        'eu-south-1' => 'Avrupa (Milano) eu-south-1',
        'ap-south-1' => 'Asya (Mumbai) ap-south-1',
        'ap-southeast-1' => 'Asya (Singapur) ap-southeast-1',
        'ap-southeast-2' => 'Asya (Sidney) ap-southeast-2',
        'ap-southeast-3' => 'Asya (Cakarta) ap-southeast-3',
        'ap-northeast-1' => 'Asya (Tokyo) ap-northeast-1',
        'ap-northeast-2' => 'Asya (Seul) ap-northeast-2',
        'ap-northeast-3' => 'Asya (Osaka) ap-northeast-3',
        'il-central-1' => 'İsrail (Tel Aviv) il-central-1',
        'me-south-1' => 'Orta Doğu (Bahreyn) me-south-1',
        'af-south-1' => 'Afrika (Cape Town) af-south-1',
        'sa-east-1' => 'Güney Amerika (São Paulo) sa-east-1',
    ];

    public function key(): string
    {
        return 'eposta';
    }

    public function title(): string
    {
        return __('E-posta gönderimi');
    }

    public function area(): PanelArea
    {
        // Parola sıfırlama iletileri de bu servisle gider; servisi değiştiren, yöneticinin hesabını ele geçirebilir.
        return PanelArea::Administration;
    }

    /** Kayıtlı parola, girildiği sunucudan başkasına gönderilmez. */
    public function protect(array $previous, array $content): array
    {
        if ($content['smtp_host'] !== $previous['smtp_host'] && $content['smtp_password'] === $previous['smtp_password']) {
            $content['smtp_password'] = null;
        }

        return $content;
    }

    public function description(): string
    {
        return __('Sitenin gönderdiği bütün e-postaların servisi, göndericisi ve bildirim şablonu. Alıcılar her formun kendi sayfasındadır.');
    }

    /** @return array<string, string> kayıtlı ad => panelde görünen ad */
    public static function providers(): array
    {
        return ['sunucu' => 'Sunucunun kendi ayarı', 'smtp' => 'SMTP', 'resend' => 'Resend', 'ses' => 'Amazon SES', 'unosend' => 'Unosend'];
    }

    /** Servis seçimi eklenmeden önce kaydedilen içerikte yalnızca SMTP açma düğmesi vardı. */
    public function complete(?array $content): array
    {
        if (! isset($content['provider']) && ! empty($content['smtp_enabled'])) {
            $content['provider'] = 'smtp';
        }

        return parent::complete($content);
    }

    protected function places(): array
    {
        return [
            'Gönderici' => ['eposta', 'Sitenin gönderdiği e-postalarda "Kimden" satırında görünür.'],
            'Gönderim servisi' => ['eposta', 'E-postaları gönderen hesap. Tanımlanmazsa form bildirimleri gitmez.'],
            'Bildirim şablonu' => ['eposta', 'Form bildirimlerinde yanıtların üstünde ve altında yazan metin.'],
        ];
    }

    protected function groups(): array
    {
        $secret = 'Şifreli saklanır ve bir daha gösterilmez. Değiştirmek için yenisini yazın, boş bırakırsanız kayıtlı değer kalır.';

        return [
            'Gönderici' => [
                Field::text('from_name', 'Gönderici adı', 120)->siteOnly()->note('Boşsa site adı kullanılır.')->rules('not_regex:/[\r\n]/'),
                Field::text('from_address', 'Gönderici adresi')->siteOnly()->rules('email')
                    ->note('Sitenin alan adına ait bir adres olmalı. Boşsa kurulumdaki adres kullanılır.'),
            ],
            'Gönderim servisi' => [
                Field::select('provider', 'E-postayı gönderecek servis', self::providers())->siteOnly()->default('sunucu')
                    ->note('Form bildirimleri ve panelin parola sıfırlama iletileri bu servisle gider. Seçilmeyen servislerin bilgileri silinmez. Canlı olmayan kurulum hiçbir zaman gerçek e-posta göndermez.'),
                Field::text('smtp_host', 'Sunucu')->siteOnly()->showWhen('provider', 'smtp')->rules('regex:/^[a-z0-9.\-]+$/i')->placeholder('smtp.ornek.org'),
                Field::number('smtp_port', 'Port', 1, 65535)->siteOnly()->showWhen('provider', 'smtp')->default(587),
                Field::select('smtp_encryption', 'Şifreleme', ['tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)'])->siteOnly()->showWhen('provider', 'smtp')->default('tls'),
                Field::text('smtp_username', 'Kullanıcı adı')->siteOnly()->showWhen('provider', 'smtp'),
                Field::secret('smtp_password', 'Parola')->showWhen('provider', 'smtp')->note($secret),
                Field::secret('resend_key', 'Resend API anahtarı')->showWhen('provider', 'resend')->placeholder('re_…')
                    ->note('Resend’de API Keys sayfasından, yalnızca gönderim (Sending access) yetkisiyle oluşturun. Gönderici alan adını Domains sayfasında doğrulayın.'),
                Field::select('ses_region', 'Amazon SES bölgesi', self::SES_REGIONS)->siteOnly()->default('eu-central-1')->showWhen('provider', 'ses')
                    ->note('Alan adını doğruladığınız bölge.'),
                Field::text('ses_key_id', 'Erişim anahtarı kimliği (Access key ID)', 128)->siteOnly()->showWhen('provider', 'ses')->rules('regex:/^[A-Z0-9]{16,128}$/')
                    ->note('AWS IAM’de yalnızca ses:SendEmail ve ses:SendRawEmail izni olan ayrı bir kullanıcı açın. SMTP kullanıcı adı burada çalışmaz.'),
                Field::secret('ses_secret', 'Gizli erişim anahtarı (Secret access key)')->showWhen('provider', 'ses')->note($secret),
                Field::secret('unosend_key', 'Unosend API anahtarı')->showWhen('provider', 'unosend')->placeholder('un_…')
                    ->note('Unosend’de API Keys sayfasından oluşturun, gönderici alan adını Domains sayfasında doğrulayın. Açılma ve tıklama izlemesi her iletide kapatılır.'),
            ],
            'Bildirim şablonu' => [
                Field::textarea('intro', 'Giriş metni', 500)->translatable()->default(Languages::copy('site.mail.intro'))
                    ->note('{form} formun adıdır. Gönderilen alanlar bu metnin altına eklenir.'),
                Field::textarea('footer', 'Kapanış metni', 500)->translatable()->note('Ör. gizlilik uyarısı. Boş bırakılabilir.'),
            ],
        ];
    }

    /** Seçilen servisin çalışması için doldurulacak ilk alan. Eksikse iletiler sunucunun kendi ayarıyla gider. */
    public static function missing(array $content): ?string
    {
        return match ($content['provider']) {
            'smtp' => blank($content['smtp_host']) ? 'SMTP sunucusu' : (filled($content['smtp_username']) && ! Secrets::exists($content['smtp_password']) ? 'Parola' : null),
            'resend' => ! Secrets::exists($content['resend_key']) ? 'Resend API anahtarı' : null,
            'unosend' => ! Secrets::exists($content['unosend_key']) ? 'Unosend API anahtarı' : null,
            'ses' => blank($content['ses_key_id']) ? 'Erişim anahtarı kimliği (Access key ID)' : (! Secrets::exists($content['ses_secret']) ? 'Gizli erişim anahtarı (Secret access key)' : null),
            default => null,
        };
    }

    public function notices(array $content, callable $all): array
    {
        $service = self::providers()[$content['provider']];

        return match (true) {
            ($missing = self::missing($content)) !== null => [__(':service henüz kullanılmıyor, e-postalar sunucunun kendi ayarıyla gidiyor. Eksik: :missing.', ['service' => $service, 'missing' => __($missing)])],
            $content['provider'] === 'sunucu' && ! app(MailTransport::class)->ready() => [__('Sunucuda e-posta hesabı tanımlı değil; form bildirimleri ve parola sıfırlama iletileri gitmez. Yukarıdan bir gönderim servisi seçin.')],
            $content['provider'] !== 'sunucu' && blank($content['from_address']) => [__('Gönderici adresi boş; kurulumdaki adres kullanılıyor. :service bu adresi kabul etmezse e-posta gitmez.', ['service' => $service])],
            default => [],
        };
    }
}
