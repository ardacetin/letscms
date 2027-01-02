<?php

namespace App\Settings\Sections;

use App\Settings\Field;

class QuickContact extends Tool
{
    public function key(): string
    {
        return 'hizli-iletisim';
    }

    public function title(): string
    {
        return __('Hızlı iletişim');
    }

    public function description(): string
    {
        return __('Telefon, e-posta ve WhatsApp bağlantıları. Ziyaretçi bağlantıya basmadan hiçbir dış hizmete istek gitmez.');
    }

    protected function places(): array
    {
        return [
            'Durum' => ['yok', 'Aracı açıp kapatır ve hangi dillerde görüneceğini belirler.'],
            'Kapsam ve zaman' => ['yok', 'Aracın hangi sayfalarda ve hangi tarihler arasında görüneceği.'],
            'Düğme' => ['kose', 'Sayfanın köşesinde duran düğmenin metni, simgesi ve yeri.'],
            'Kanallar' => ['kose', 'Düğmeye basınca açılan telefon, e-posta ve WhatsApp bağlantıları. Yalnızca açtığınız kanallar görünür.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Durum' => $this->statusFields(),
            'Kanallar' => [
                Field::toggle('phone_enabled', 'Telefon')->default(true),
                Field::text('phone', 'Telefon numarası', 40)->siteOnly()->rules('regex:/^[0-9 +()\-]+$/')->note('Boşsa Genel ayarlardaki telefon kullanılır.'),
                Field::toggle('email_enabled', 'E-posta')->default(true),
                Field::text('email', 'E-posta adresi')->siteOnly()->rules('email')->note('Boşsa Genel ayarlardaki e-posta kullanılır.'),
                Field::toggle('whatsapp_enabled', 'WhatsApp'),
                Field::text('whatsapp', 'WhatsApp numarası', 40)->siteOnly()->rules('regex:/^\+?[0-9 ()\-]{8,}$/')->note('Ülke koduyla. Ör. +90 212 555 00 00')
                    ->placeholder('+90'),
                Field::text('whatsapp_text', 'Hazır mesaj', 200)->translatable()->note('WhatsApp açıldığında yazılı gelir; ziyaretçi değiştirebilir.'),
            ],
            'Düğme' => $this->buttonFields('konusma', 'site.tools.contact'),
            'Kapsam ve zaman' => $this->scopeFields(10),
        ];
    }

    /** @return list<array{type: string, value: string, url: string}> */
    public static function channels(array $content, array $general, string $locale): array
    {
        $phone = $content['phone'] ?? $general['phone'];
        $email = $content['email'] ?? $general['email'];
        $digits = fn (?string $number) => preg_replace('/[^0-9]/', '', (string) $number);

        return array_values(array_filter([
            $content['phone_enabled'] && filled($phone) ? ['type' => 'phone', 'value' => $phone, 'url' => 'tel:'.preg_replace('/[^0-9+]/', '', $phone)] : null,
            $content['email_enabled'] && filled($email) ? ['type' => 'email', 'value' => $email, 'url' => 'mailto:'.$email] : null,
            $content['whatsapp_enabled'] && filled($content['whatsapp']) ? [
                'type' => 'whatsapp', 'value' => $content['whatsapp'],
                'url' => 'https://wa.me/'.$digits($content['whatsapp']).(($text = $content['whatsapp_text'][$locale] ?? '') === '' ? '' : '?text='.rawurlencode($text)),
            ] : null,
        ]));
    }

    public function notices(array $content, callable $all): array
    {
        return [...parent::notices($content, $all), ...($content['enabled'] && self::channels($content, $all('genel'), config('site.default_locale')) === [] ? [__('Hızlı iletişim sitede henüz görünmüyor. Eksik: açık bir kanal ve onun numarası veya adresi.')] : [])];
    }
}
