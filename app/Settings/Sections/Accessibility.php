<?php

namespace App\Settings\Sections;

use App\Settings\Field;
use App\Site\Languages;

class Accessibility extends Tool
{
    public const CONTROLS = [
        'metin' => 'Metin boyutu (%200’e kadar)', 'satir' => 'Satır aralığı', 'harf' => 'Harf aralığı', 'yazi' => 'Okunaklı yazı tipi',
        'kontrast' => 'Yüksek kontrast', 'baglanti' => 'Bağlantıların altını çizme', 'odak' => 'Belirgin odak göstergesi',
        'hareket' => 'Hareketi azaltma', 'kayan' => 'Kayan içeriği durdurma',
    ];

    public function key(): string
    {
        return 'erisilebilirlik';
    }

    public function title(): string
    {
        return __('Erişilebilirlik');
    }

    public function description(): string
    {
        return __('Ziyaretçinin kendi tarayıcısında metin boyutu, kontrast ve hareket gibi tercihleri değiştirdiği pencere. Bu araç tek başına erişilebilirlik uygunluğu sağlamaz; sitenin kendisi araç kapalıyken de erişilebilir olmalıdır.');
    }

    protected function places(): array
    {
        return [
            'Durum' => ['yok', 'Aracı açıp kapatır ve hangi dillerde görüneceğini belirler.'],
            'Kapsam ve zaman' => ['yok', 'Aracın hangi sayfalarda ve hangi tarihler arasında görüneceği.'],
            'Düğme' => ['kose', 'Sayfanın köşesinde duran düğmenin metni, simgesi ve yeri.'],
            'Pencere' => ['pencere', 'Ziyaretçi düğmeye basınca açılan tercih penceresi.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Durum' => $this->statusFields(),
            'Düğme' => $this->buttonFields('kisi', 'site.tools.accessibility', 'sol-alt'),
            'Pencere' => [
                Field::text('title', 'Pencere başlığı', 80)->translatable()->default(Languages::copy('site.accessibility.title')),
                Field::textarea('text', 'Açıklama', 300)->translatable()->default(Languages::copy('site.accessibility.text')),
                Field::select('theme', 'Pencerenin teması', ['acik' => 'Açık', 'koyu' => 'Koyu'])->default('acik'),
                Field::choices('controls', 'Sunulan kontroller', self::CONTROLS)->default(array_keys(self::CONTROLS)),
                Field::select('storage_days', 'Tercihlerin saklanma süresi', [
                    '0' => 'Sekme kapanana kadar', '30' => '30 gün', '90' => '90 gün', '180' => '180 gün', '365' => '1 yıl',
                ])->default('180')->note('Tercihler yalnızca ziyaretçinin tarayıcısında durur; sunucuya gönderilmez.'),
            ],
            'Kapsam ve zaman' => $this->scopeFields(20),
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return [...parent::notices($content, $all), ...($content['enabled'] && $content['controls'] === [] ? [__('Erişilebilirlik aracı sitede henüz görünmüyor. Eksik: sunulacak en az bir kontrol.')] : [])];
    }
}
