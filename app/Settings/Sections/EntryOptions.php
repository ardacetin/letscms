<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Forms\Entries;
use App\Settings\Field;
use App\Settings\Section;

class EntryOptions extends Section
{
    public function key(): string
    {
        return 'form-yanitlari';
    }

    public function title(): string
    {
        return __('Yanıtların saklanması');
    }

    public function area(): PanelArea
    {
        return PanelArea::Entries;
    }

    public function menuArea(): PanelArea
    {
        return PanelArea::Forms;
    }

    public function description(): string
    {
        return __('Formlara yazılanların panelde ne kadar duracağı. Yanıtlar kişisel veridir: aydınlatma metninizde sakladığınızı ve süresini belirtin.');
    }

    protected function groups(): array
    {
        return [
            'Saklama' => [
                Field::toggle('store', 'Form yanıtlarını panelde sakla')->default(true)
                    ->note('Kapatınca yeni yanıtlar yalnızca e-postayla gider; saklanmış olanlar süreleri dolana kadar durur. Tek bir formu dışarıda bırakmak için o formdaki "Bu formun yanıtlarını panelde saklama" seçeneğini açın.'),
                Field::toggle('files', 'Yüklenen dosyaları da sakla')->default(true)
                    ->note('Dosyalar toplam 1 GB olunca yenileri saklanmaz, yalnızca bildirim e-postasına eklenir.'),
                Field::number('days', 'Saklama süresi (gün)', 1, 3650)->default(180)->rules('required')
                    ->note('Süresi dolan yanıt ve dosyaları kendiliğinden ve kalıcı olarak silinir.'),
            ],
        ];
    }

    public function notices(array $content, callable $all): array
    {
        $count = Entries::expired((int) $content['days'])->count();

        return $count === 0 ? [] : [__('Yayımlanınca saklama süresi dolmuş sayılan :count yanıt kalıcı olarak silinir.', ['count' => $count])];
    }
}
