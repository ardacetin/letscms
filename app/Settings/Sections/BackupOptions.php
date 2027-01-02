<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Section;

class BackupOptions extends Section
{
    public function key(): string
    {
        return 'yedekleme';
    }

    public function title(): string
    {
        return __('Otomatik yedek');
    }

    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function description(): string
    {
        return __('Süresi gelince, paneli açan ilk kullanıcıdan sonra arka planda alınır. Panel hiç açılmadıysa içerik de değişmediği için yedek alınmaz.');
    }

    protected function places(): array
    {
        return [
            'Otomatik yedek' => ['panel', 'Alınan yedekler Yedekler ekranında listelenir.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Otomatik yedek' => [
                Field::select('auto', 'Ne sıklıkla', ['kapali' => 'Kapalı', 'gunluk' => 'Her gün', 'haftalik' => 'Her hafta'])->default('kapali')
                    ->note('Yedek, sitenin sunucusuna alınır ve "Yedekler" ekranında listelenir. Oradan indirir, geri yükler veya silersiniz.'),
                Field::toggle('media', 'Medya dosyalarını da ekle')->default(true)
                    ->note('Her yedek medya kadar yer kaplar. Medya büyükse kapatın ve medyayı hosting panelinden yedekleyin.'),
                Field::number('keep', 'Saklanacak yedek sayısı', 1, 30)->default(5)
                    ->note('Fazlası silinir. Elle aldığınız ve yüklediğiniz yedekler sayılmaz, siz silmeden silinmez.'),
            ],
        ];
    }
}
