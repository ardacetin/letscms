<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Section;
use App\Site\Site;

class ContentOptions extends Section
{
    public const BLOCKS = [
        'app-hero' => 'Açılış alanı', 'app-richtext' => 'Zengin metin', 'app-textimage' => 'Metin ve görsel', 'app-picture' => 'Görsel', 'app-buttons' => 'Düğmeler',
        'app-servicecards' => 'Hizmet kartları', 'app-latestnews' => 'Son haberler', 'app-entries' => 'İçerik listesi', 'app-calltoaction' => 'Çağrı alanı',
        'app-newsletter' => 'Bülten kaydı', 'app-form' => 'Form', 'app-documents' => 'Belgeler',
        'app-gallery' => 'Fotoğraf galerisi', 'app-table' => 'Tablo', 'app-columns' => 'Sütunlar',
        'app-quote' => 'Alıntı', 'app-accordion' => 'Akordeon',
    ];

    public function __construct(private readonly Site $site) {}

    public function key(): string
    {
        return 'icerik';
    }

    public function title(): string
    {
        return __('İçerik seçenekleri');
    }

    /** Editör kendi blok sınırını genişletemesin diye Genel ayarlar yetkisi ister. */
    public function area(): PanelArea
    {
        return PanelArea::General;
    }

    public function description(): string
    {
        return __('Haber kategorileri, liste uzunluğu ve editörün kullanabileceği bloklar. Ana sayfa, Sayfalar bölümünde "Ana sayfa" düzeni verilen sayfadır.');
    }

    protected function siteDefaults(): array
    {
        return ['categories' => array_map(
            fn (array $category) => ['slug' => $category['key'], 'name' => $category['label']],
            $this->site->section('categories'),
        )];
    }

    protected function places(): array
    {
        return [
            'Haberler' => ['icerik', 'Haber listesindeki kategori adları ve bir sayfada kaç haber görüneceği.'],
            'Editör' => ['panel', 'Sayfa ve haber düzenlerken "İçerik Ekle" düğmesinde çıkan bloklar. Kapatılan blok eski sayfalarda görünmeye devam eder.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Haberler' => [
                Field::repeater('categories', 'Kategori', [
                    Field::text('name', 'Kategori adı', 60)->translatable(),
                    Field::text('slug', 'Adres adı', 40)->slugOf('name')->rules('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'distinct')
                        ->note('Boşsa addan üretilir. Küçük harf, rakam ve tire. Yayındaki haberler bu adla bağlıdır; değiştirirseniz haberlerin kategorisi boşa düşer.'),
                ], 'name')->trigger('Kategori ekle'),
                Field::number('news_per_page', 'Haber listesinde sayfa başına kayıt', 3, 48)->default(9),
            ],
            'Editör' => [
                Field::choices('editor_blocks', 'Editörün ekleyebileceği bloklar', self::BLOCKS)->default(array_keys(self::BLOCKS))
                    ->note('Yönetici bütün blokları kullanır. Sayfada önceden bulunan blok, kapatılsa da kalır ve düzenlenebilir.'),
            ],
        ];
    }
}
