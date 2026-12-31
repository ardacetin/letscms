<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;

class Mail extends Section
{
    public function key(): string
    {
        return 'eposta';
    }

    public function title(): string
    {
        return 'E-posta gönderimi';
    }

    public function area(): PanelArea
    {
        return PanelArea::Forms;
    }

    public function description(): string
    {
        return 'Form bildirimlerinin göndericisi, SMTP hesabı ve bildirim şablonu. Alıcılar her formun kendi sayfasındadır.';
    }

    protected function groups(): array
    {
        return [
            'Gönderici' => [
                Field::text('from_name', 'Gönderici adı', 120)->siteOnly()->note('Boşsa site adı kullanılır.')->rules('not_regex:/[\r\n]/'),
                Field::text('from_address', 'Gönderici adresi')->siteOnly()->rules('email')
                    ->note('Sitenin alan adına ait bir adres olmalı. Boşsa kurulumdaki adres kullanılır.'),
            ],
            'SMTP hesabı' => [
                Field::toggle('smtp_enabled', 'Buradaki SMTP hesabını kullan')->siteOnly()
                    ->note('Kapalıyken sunucu kurulumundaki e-posta ayarı geçerlidir. Canlı olmayan kurulum hiçbir zaman gerçek e-posta göndermez.'),
                Field::text('smtp_host', 'Sunucu')->siteOnly()->rules('regex:/^[a-z0-9.\-]+$/i')->placeholder('smtp.ornek.org'),
                Field::number('smtp_port', 'Port', 1, 65535)->siteOnly()->default(587),
                Field::select('smtp_encryption', 'Şifreleme', ['tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)'])->siteOnly()->default('tls'),
                Field::text('smtp_username', 'Kullanıcı adı')->siteOnly(),
                Field::secret('smtp_password', 'Parola')->note('Şifreli saklanır ve bir daha gösterilmez. Değiştirmek için yeni parolayı yazın, boş bırakırsanız kayıtlı parola kalır.'),
            ],
            'Bildirim şablonu' => [
                Field::textarea('intro', 'Giriş metni', 500)->translatable()->default(['tr' => 'Web sitesindeki "{form}" formu dolduruldu.', 'en' => 'The "{form}" form on the website was submitted.'])
                    ->note('{form} formun adıdır. Gönderilen alanlar bu metnin altına eklenir.'),
                Field::textarea('footer', 'Kapanış metni', 500)->translatable()->note('Ör. gizlilik uyarısı. Boş bırakılabilir.'),
            ],
        ];
    }

    public function problems(array $content, callable $all): array
    {
        if (! $content['smtp_enabled']) {
            return [];
        }

        return blank($content['smtp_host']) || blank($content['from_address'])
            ? [new Problem('SMTP hesabı açıkken sunucu ve gönderici adresi dolu olmalı.')]
            : [];
    }
}
