<?php

namespace App\Settings\Sections;

use App\Models\Page;
use App\Settings\Field;
use App\Support\ExternalUrl;
use Closure;

class Announcement extends Tool
{
    public function key(): string
    {
        return 'duyuru';
    }

    public function title(): string
    {
        return __('Duyuru bandı');
    }

    public function description(): string
    {
        return __('Sayfanın üstünde veya içeriğin hemen önünde duran tek cümlelik bant. Sayfayı örtmez, içeriği aşağı iter.');
    }

    protected function places(): array
    {
        return [
            'Durum' => ['yok', 'Aracı açıp kapatır ve hangi dillerde görüneceğini belirler.'],
            'Kapsam ve zaman' => ['yok', 'Aracın hangi sayfalarda ve hangi tarihler arasında görüneceği.'],
            'Metin ve bağlantı' => ['bant', 'Bantta yazan cümle ve yanındaki bağlantı.'],
            'Görünüm' => ['bant', 'Bandın rengi, simgesi ve sayfadaki yeri.'],
            'Kapatma ve tekrar' => ['bant', 'Ziyaretçinin bandı kapatıp kapatamayacağı ve ne zaman yeniden göreceği.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Durum' => $this->statusFields(),
            'Metin ve bağlantı' => [
                Field::text('title', 'Başlık', 60)->translatable()->note('Boş bırakılabilir. Metinden önce kalın yazılır.'),
                Field::text('text', 'Duyuru metni', 200)->translatable()->note('Boş olduğu dilde bant görünmez.'),
                Field::text('link_label', 'Bağlantı metni', 60)->translatable(),
                Field::select('link_page', 'İç sayfa', fn () => ['' => 'Seçilmedi'] + Page::query()->with('translations')->orderBy('id')->get()
                    ->mapWithKeys(fn (Page $page) => [(string) $page->id => (string) $page->title])->all())->siteOnly(),
                Field::text('link_url', 'Dış adres', 500)->placeholder('https://')->siteOnly()
                    ->rules(fn (string $attribute, mixed $value, Closure $fail) => ExternalUrl::clean($value) === null ? $fail(__('Dış adres https:// ile başlamalı.')) : null)
                    ->note('Yalnızca iç sayfa seçilmediğinde kullanılır.'),
            ],
            'Görünüm' => [
                Field::select('icon', 'Simge', self::ICONS)->default('megafon'),
                Field::select('tone', 'Renk', self::TONES)->default('vurgu'),
                Field::select('size', 'Boyut', ['ince' => 'İnce', 'olagan' => 'Olağan', 'buyuk' => 'Büyük'])->default('olagan'),
                Field::select('position', 'Konum', ['ust' => 'Üst menünün üstünde', 'icerik' => 'Üst menünün altında, içerikten önce'])->default('ust')
                    ->note('Dikey kenar menüsünde ve görsel üzerindeki şeffaf menüde bant her zaman en üstte durur.'),
                Field::number('padding_y', 'Üst ve alt iç boşluk (piksel)', 4, 48)->default(12),
                Field::select('mobile', 'Dar ekranda', ['tam' => 'Masaüstündeki gibi', 'simge' => 'Simgesiz', 'gizle' => 'Görünmesin'])->default('tam'),
            ],
            'Kapatma ve tekrar' => [
                Field::toggle('dismissible', 'Ziyaretçi kapatabilsin')->default(true),
                Field::select('repeat', 'Kapatıldıktan sonra', [
                    'degisene' => 'Duyuru değişene kadar gösterme', 'oturum' => 'Sonraki ziyarette yeniden göster', 'gun' => 'Belirli gün sonra yeniden göster',
                ])->default('degisene'),
                Field::number('repeat_days', 'Yeniden gösterme süresi (gün)', 1, 365)->default(7)->showWhen('repeat', 'gun'),
            ],
            'Kapsam ve zaman' => $this->scopeFields(1),
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return [...parent::notices($content, $all), ...($content['enabled'] && array_filter($content['text']) === [] ? [__('Duyuru bandı sitede henüz görünmüyor. Eksik: duyuru metni.')] : [])];
    }
}
