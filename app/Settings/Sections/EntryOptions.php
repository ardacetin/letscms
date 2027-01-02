<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Forms\Entries;
use App\Settings\Field;
use App\Settings\Section;

class EntryOptions extends Section
{
    private const LONGEST = 3650;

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

    public function description(): string
    {
        return __('Formlara yazılanların panelde ne kadar duracağı. Yanıtlar kişisel veridir: aydınlatma metninizde sakladığınızı ve süresini belirtin.');
    }

    protected function places(): array
    {
        return [
            'Saklama' => ['panel', 'Form yanıtları ekranında duran kayıtlar.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Saklama' => [
                Field::toggle('store', 'Form yanıtlarını panelde sakla')->default(true)
                    ->note('Kapatınca yeni yanıtlar yalnızca e-postayla gider; saklanmış olanlar süreleri dolana kadar durur. Tek bir formu dışarıda bırakmak için o formdaki "Bu formun yanıtlarını panelde saklama" seçeneğini açın.'),
                Field::toggle('files', 'Yüklenen dosyaları da sakla')->default(true)
                    ->note('Dosyalar toplam 1 GB olunca yenileri saklanmaz, yalnızca bildirim e-postasına eklenir.'),
                Field::toggle('forever', 'Süresiz sakla')
                    ->note('Yanıtlar siz silene kadar durur. Kişisel veriyi gereğinden uzun saklamamak sizin sorumluluğunuzdadır.'),
                Field::number('days', 'Saklama süresi (gün)', 1, self::LONGEST)->default(180)->showWhen('forever', false)
                    ->note('Süresi dolan yanıt ve dosyaları kendiliğinden ve kalıcı olarak silinir.'),
            ],
        ];
    }

    public function notices(array $content, callable $all): array
    {
        $count = ($content['forever'] ?? false) ? 0 : Entries::expired((int) $content['days'])->count();

        return $count === 0 ? [] : [__('Yayımlanınca saklama süresi dolmuş sayılan :count yanıt kalıcı olarak silinir.', ['count' => $count])];
    }

    /** Süresiz seçilince gün sayısı da en uzun değere çekilir: eski sürüme dönülürse veya seçim kaldırılırsa yanıtlar hemen silinmez. */
    public function protect(array $previous, array $content): array
    {
        return ($content['forever'] ?? false) ? ['days' => self::LONGEST] + $content : $content;
    }

    public function destroysData(array $content): bool
    {
        return $this->notices($content, fn () => []) !== [];
    }
}
