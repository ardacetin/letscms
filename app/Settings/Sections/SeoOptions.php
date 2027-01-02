<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Section;
use App\Site\Languages;
use Closure;

class SeoOptions extends Section
{
    public function key(): string
    {
        return 'seo';
    }

    public function title(): string
    {
        return __('Arama motoru ayarları');
    }

    public function area(): PanelArea
    {
        return PanelArea::Seo;
    }

    public function description(): string
    {
        return __('Kendi değeri olmayan sayfaların üst verileri, arama motoru görünürlüğü ve site haritası. Tek bir sayfanın değerleri o sayfanın formundadır.');
    }

    protected function places(): array
    {
        return [
            'Varsayılan üst veriler' => ['arama', 'Google sonuçlarında ve bağlantı paylaşılınca görünen başlık, açıklama ve görsel. Kendi değeri olan sayfa onu kullanır.'],
            'Arama motoru görünürlüğü' => ['arama', 'Sitenin Google ve benzerlerinde çıkıp çıkmayacağı.'],
            'Bulunamayan sayfalar' => ['panel', 'Ziyaretçinin açmaya çalıştığı ama sitede olmayan adreslerin listesi.'],
            'Yapısal veri' => ['arama', 'Arama motorlarının kurumunuzu ve haberlerinizi tanıması için sayfaya eklenen görünmez bilgi.'],
            'Site haritası' => ['arama', 'Arama motorlarına verilen sayfa listesi. Ziyaretçi görmez.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Varsayılan üst veriler' => [
                Field::text('title_pattern', 'Başlık biçimi', 80)->translatable()->default(array_map(fn () => '{baslik} | {site}', Languages::available()))
                    ->note('{baslik} sayfanın başlığı, {site} site adıdır.')
                    ->rules(fn (string $attribute, mixed $value, Closure $fail) => str_contains((string) $value, '{baslik}') || blank($value)
                        ? null : $fail(__('Başlık biçiminde {baslik} yer almalı.'))),
                Field::text('description', 'Varsayılan açıklama', 300)->translatable()->siteOnly()->note('Özeti ve SEO açıklaması olmayan sayfalarda kullanılır.'),
                Field::media('share', 'Varsayılan paylaşım görseli', 1200 / 630)->note('1200 × 630 piksel. Kendi görseli olmayan sayfalarda kullanılır.'),
            ],
            'Arama motoru görünürlüğü' => [
                Field::toggle('indexable', 'Arama motorları siteyi listeleyebilir')->default(true)
                    ->note('Kapalıyken robots.txt bütün siteyi kapatır ve sayfalara noindex eklenir. Canlı olmayan kurulumlar her zaman kapalıdır.'),
            ],
            'Bulunamayan sayfalar' => [
                Field::toggle('missing_pages', 'Bulunamayan adresleri (404) kaydet')->default(true)
                    ->note('Ziyaretçilerin açıp bulamadığı adresler, kaç kez istendiği ve bağlantının nerede olduğu listelenir; tek tıkla doğru sayfaya yönlendirirsiniz. IP adresi veya arama sözcüğü tutulmaz. Kapatılınca yeni kayıt eklenmez, var olan liste silinmez.'),
            ],
            'Yapısal veri' => [
                Field::toggle('structured_data', 'Kurum, haber ve sayfa yolu bilgisini arama motorlarına ver')->default(true)
                    ->note('Genel ayarlardaki ad, logo, iletişim ve sosyal hesaplar ile haberlerin tarih ve yazar bilgisi schema.org biçiminde eklenir. Sayfanın görünümü değişmez.'),
                Field::select('organization_type', 'Kurum türü', [
                    'Organization' => 'Kurum veya şirket', 'NGO' => 'Vakıf veya dernek', 'EducationalOrganization' => 'Eğitim kurumu', 'LocalBusiness' => 'Yerel işletme',
                    'MedicalOrganization' => 'Sağlık kurumu', 'GovernmentOrganization' => 'Kamu kurumu', 'NewsMediaOrganization' => 'Haber kuruluşu',
                ])->default('Organization'),
            ],
            'Site haritası' => [
                Field::toggle('sitemap', 'Site haritası yayımlansın')->default(true)->note('/sitemap.xml adresinde, yalnızca yayındaki içerik.'),
                Field::choices('sitemap_types', 'Haritaya girenler', ['pages' => 'Sayfalar', 'news' => 'Haberler', 'announcement' => 'Duyurular'])
                    ->default(['pages', 'news', 'announcement']),
            ],
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return $content['indexable'] ? [] : [__('Bu ayarla site arama sonuçlarından çıkar.')];
    }
}
