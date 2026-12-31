<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Models\Page;
use App\Settings\Field;
use App\Settings\Problem;
use App\Settings\Section;
use App\Support\SiteTime;

/**
 * Site araçlarının ortak ayarları: durum, metin, görünüm, konum, kapsam ve zaman.
 * Kapatılan araç ayarlarını korur; sayfaya ne betiği ne stili eklenir.
 */
abstract class Tool extends Section
{
    public const ICONS = [
        'kisi' => 'İnsan', 'goz' => 'Göz', 'konusma' => 'Konuşma balonu', 'telefon' => 'Telefon', 'zarf' => 'Zarf',
        'yukari' => 'Yukarı ok', 'megafon' => 'Megafon', 'bilgi' => 'Bilgi', 'yok' => 'Simge yok',
    ];

    public const TONES = ['marka' => 'Marka rengi', 'vurgu' => 'Vurgu rengi', 'koyu' => 'Koyu', 'acik' => 'Açık'];

    public const TYPES = [
        'home' => 'Ana sayfa', 'standard' => 'Standart sayfalar', 'news' => 'Haber listesi', 'article' => 'Haberler ve duyurular', 'contact' => 'İletişim sayfası',
    ];

    public function area(): PanelArea
    {
        return PanelArea::Tools;
    }

    protected function statusFields(): array
    {
        return [
            Field::toggle('enabled', 'Araç sitede açık'),
            Field::choices('locales', 'Göründüğü diller', General::languages())->note('Hiçbiri seçilmezse bütün dillerde görünür.'),
        ];
    }

    /** Ekranın köşesinde duran düğmenin görünüşü. */
    protected function buttonFields(string $icon, string $label, string $position = 'sag-alt'): array
    {
        return [
            Field::text('label', 'Düğmede görünen metin', 40)->translatable()->default(self::copy($label))->note('Boşsa düğmede yalnızca simge görünür.'),
            Field::text('accessible_name', 'Ekran okuyucunun okuduğu ad', 90)->translatable()
                ->note('Görünen metni aynen içermeli. Boşsa görünen metin veya aracın adı okunur.'),
            Field::select('icon', 'Simge', self::ICONS)->default($icon),
            Field::select('size', 'Boyut', ['44' => 'Küçük (44 piksel)', '52' => 'Orta (52 piksel)', '64' => 'Büyük (64 piksel)'])->default('52'),
            Field::select('tone', 'Renk', self::TONES)->default('marka')->note('Renkler temadan gelir; kontrastları Tema ayarlarında denetlenir.'),
            Field::select('position', 'Sayfadaki konum', [
                'sag-alt' => 'Sağ alt köşe', 'sol-alt' => 'Sol alt köşe', 'sag-orta' => 'Sağ kenarın ortası', 'sol-orta' => 'Sol kenarın ortası',
            ])->default($position)->note('Dar ekranda kenar ortasındaki düğmeler alt köşeye iner.'),
            Field::number('offset_x', 'Yan kenardan boşluk (piksel)', 0, 120)->default(20),
            Field::number('offset_y', 'Alt kenardan boşluk (piksel)', 0, 240)->default(20),
            Field::select('mobile', 'Dar ekranda', ['tam' => 'Masaüstündeki gibi', 'simge' => 'Yalnızca simge', 'gizle' => 'Görünmesin'])->default('simge'),
        ];
    }

    protected function scopeFields(int $priority): array
    {
        return [
            Field::select('scope', 'Nerede görünsün', [
                'hepsi' => 'Bütün sayfalarda', 'dahil' => 'Yalnızca seçilenlerde', 'haric' => 'Seçilenler dışında her yerde',
            ])->default('hepsi'),
            Field::choices('scope_types', 'İçerik türleri', self::TYPES),
            Field::choices('scope_pages', 'Sayfalar', fn () => Page::query()->with('translations')->orderBy('id')->get()
                ->mapWithKeys(fn (Page $page) => [(string) $page->id => (string) $page->title])->all())->siteOnly(),
            Field::date('starts_at', 'Başlangıç')->siteOnly()->note('Boşsa hemen başlar.'),
            Field::date('ends_at', 'Bitiş')->siteOnly()->note('Boşsa süresizdir.'),
            Field::number('priority', 'Öncelik', 1, 99)->default($priority)->note('Aynı köşedeki düğmelerde küçük sayı köşeye daha yakın durur.'),
        ];
    }

    /** @return array<string, string> metnin panelde tanımlı bütün dillerdeki karşılığı */
    protected static function copy(string $key): array
    {
        return collect(General::languages())->keys()
            ->mapWithKeys(fn (string $locale) => [$locale => trans($key, [], $locale)])->all();
    }

    public function problems(array $content, callable $all): array
    {
        $problems = [];

        [$start, $end] = [SiteTime::local($content['starts_at'] ?? null), SiteTime::local($content['ends_at'] ?? null)];

        if ($start && $end && $end->lte($start)) {
            $problems[] = new Problem('Bitiş, başlangıçtan sonra olmalı.');
        }

        if ($content['scope'] === 'dahil' && $content['scope_types'] === [] && $content['scope_pages'] === []) {
            $problems[] = new Problem('"Yalnızca seçilenlerde" için en az bir içerik türü veya sayfa seçin.');
        }

        // WCAG 2.5.3: sesle kumanda eden ziyaretçi düğmeyi gördüğü metinle çağırır.
        foreach ($content['label'] ?? [] as $locale => $label) {
            $name = $content['accessible_name'][$locale] ?? '';

            if ($name !== '' && ! str_contains(mb_strtolower($name), mb_strtolower($label))) {
                $problems[] = new Problem("Ekran okuyucu adı, düğmede görünen \"$label\" metnini aynen içermeli.");
            }
        }

        if (($content['icon'] ?? null) === 'yok' && array_filter($content['label'] ?? []) === []) {
            $problems[] = new Problem('Düğmede simge veya metinden en az biri olmalı.');
        }

        return $problems;
    }
}
