<?php

namespace App\Settings\Sections;

use App\Settings\Field;

class BackToTop extends Tool
{
    public function key(): string
    {
        return 'yukari-don';
    }

    public function title(): string
    {
        return __('Yukarı dön düğmesi');
    }

    public function description(): string
    {
        return __('Uzun sayfada başa döndüren düğme. Hareketi azaltan ziyaretçide sayfa kaymadan başa gelir.');
    }

    protected function places(): array
    {
        return [
            'Durum' => ['yok', 'Aracı açıp kapatır ve hangi dillerde görüneceğini belirler.'],
            'Kapsam ve zaman' => ['yok', 'Aracın hangi sayfalarda ve hangi tarihler arasında görüneceği.'],
            'Düğme' => ['kose', 'Sayfanın köşesinde duran düğmenin metni, simgesi ve yeri.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Durum' => [
                ...$this->statusFields(),
                Field::number('threshold', 'Görünme eşiği (piksel)', 100, 5000)->default(900)->note('Sayfa bu kadar aşağı kaydırılınca düğme görünür.'),
            ],
            'Düğme' => $this->buttonFields('yukari', 'site.tools.top'),
            'Kapsam ve zaman' => $this->scopeFields(1),
        ];
    }
}
