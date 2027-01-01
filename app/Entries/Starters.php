<?php

namespace App\Entries;

use App\Site\Languages;

/** Yeni içerik türü açılırken seçilen hazır alanlar. Metinler bütün dillerde gelir; hepsi sonra panelde değişir. */
class Starters
{
    public const NAMES = [
        'bos' => 'Boş (alanları kendim ekleyeceğim)', 'portfolyo' => 'Portfolyo veya proje', 'ekip' => 'Ekip üyesi', 'referans' => 'Referans veya müşteri',
        'etkinlik' => 'Etkinlik', 'urun' => 'Ürün veya hizmet',
    ];

    /** @return list<array<string, mixed>> türün "fields" değeri */
    public static function fields(string $starter): array
    {
        $rows = match ($starter) {
            'portfolyo' => [
                self::row('metin', 'client', ['card' => true]), self::row('tarih', 'date'), self::row('coklu', 'services', ['choices' => self::copy('services_options')]),
                self::row('baglanti', 'website'), self::row('zengin-metin', 'about'), self::row('galeri', 'gallery'),
            ],
            'ekip' => [
                self::row('metin', 'role', ['card' => true]), self::row('eposta', 'email'), self::row('telefon', 'phone'), self::row('baglanti', 'profile'), self::row('zengin-metin', 'bio'),
            ],
            'referans' => [self::row('metin', 'sector', ['card' => true]), self::row('baglanti', 'website'), self::row('uzun-metin', 'quote')],
            'etkinlik' => [
                self::row('tarih-saat', 'starts', ['card' => true, 'required' => true]), self::row('tarih-saat', 'ends'), self::row('metin', 'place', ['card' => true]),
                self::row('baglanti', 'register'), self::row('zengin-metin', 'details'),
                self::row('grup', 'program'), self::row('metin', 'hour', ['child' => true]), self::row('metin', 'session', ['child' => true]),
            ],
            'urun' => [
                self::row('sayi', 'price', ['card' => true, 'unit' => array_fill_keys(array_keys(Languages::available()), 'TL')]), self::row('zengin-metin', 'details'),
                self::row('grup', 'specs'), self::row('metin', 'spec', ['child' => true]), self::row('metin', 'value', ['child' => true]),
                self::row('galeri', 'gallery'), self::row('belge', 'brochure'),
            ],
            default => [],
        };

        return array_map(fn (array $row, int $index) => ['id' => $index + 1] + $row, $rows, array_keys($rows));
    }

    /** @return array<string, mixed> */
    public static function options(string $starter): array
    {
        return match ($starter) {
            'ekip' => ['singular' => __('Kişi'), 'layout' => 'izgara', 'sort' => 'elle', 'per_page' => 24],
            'referans' => ['singular' => __('Referans'), 'layout' => 'izgara', 'sort' => 'elle', 'per_page' => 24],
            'etkinlik' => ['singular' => __('Etkinlik'), 'layout' => 'kart', 'sort' => 'tarih-ters'],
            'urun' => ['singular' => __('Ürün'), 'layout' => 'kart', 'sort' => 'elle'],
            'portfolyo' => ['singular' => __('Proje')],
            default => [],
        };
    }

    private static function row(string $type, string $text, array $more = []): array
    {
        return ['type' => $type, 'label' => self::copy($text)] + $more;
    }

    /** @return array<string, string> */
    private static function copy(string $key): array
    {
        return Languages::copy("types.$key");
    }
}
