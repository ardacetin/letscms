<?php

namespace App\Forms;

use App\Site\Languages;

/** Yeni form açılırken seçilen hazır başlangıçlar. Metinler bütün dillerde gelir; hepsi sonra panelde değişir. */
class Templates
{
    public const NAMES = [
        'bos' => 'Boş form', 'iletisim' => 'Kısa iletişim formu', 'teklif' => 'Teklif isteği', 'randevu' => 'Randevu isteği', 'etkinlik' => 'Etkinlik kaydı',
        'basvuru' => 'İş başvurusu (iki adımlı)', 'gonullu' => 'Gönüllü başvurusu', 'anket' => 'Memnuniyet anketi',
    ];

    /** @return list<array<string, mixed>> formun "fields" değeri */
    public static function fields(string $template): array
    {
        $name = self::contact('ad', 'name', true);
        $email = self::contact('eposta', 'email', true);
        $phone = self::contact('telefon', 'phone');
        $half = ['width' => 'yarim'];
        $consent = self::row('onay', 'consent', true);

        $rows = match ($template) {
            'iletisim' => [$name, $email + $half, $phone + $half, self::contact('uzun-metin', 'message', true), $consent],
            'teklif' => [
                $name + $half, self::row('metin', 'company', more: $half), $email + $half, $phone + $half,
                self::row('coklu', 'services', true, ['choices' => self::copy('services_options')]),
                self::row('uzun-metin', 'brief', true),
                self::row('tarih', 'deadline', more: ['dates' => 'gelecek'] + $half),
                self::row('dosya', 'files', more: ['file_size' => 5, 'file_count' => 3]), $consent,
            ],
            'randevu' => [
                $name, $phone + $half + ['required' => true], $email + $half,
                self::row('tarih', 'date', true, ['dates' => 'gelecek'] + $half), self::row('saat', 'time', true, $half),
                self::row('metin', 'topic', true), self::row('uzun-metin', 'note'), $consent,
            ],
            'etkinlik' => [
                $name, $email + $half, $phone + $half,
                self::row('sayi', 'people', true, ['low' => 1, 'high' => 10] + $half),
                self::row('secim', 'attend', true, ['choices' => self::copy('attend_options')]),
                self::row('uzun-metin', 'note'), $consent,
            ],
            'basvuru' => [
                self::row('sayfa', 'step_person'), $name, $email + $half, $phone + $half + ['required' => true],
                self::row('sayfa', 'step_application'), self::row('metin', 'position', true), self::row('uzun-metin', 'letter', true),
                self::row('dosya', 'cv', true, ['file_kind' => 'belge', 'file_size' => 5]), $consent,
            ],
            'gonullu' => [
                $name, $email + $half, $phone + $half,
                self::row('coklu', 'areas', true, ['choices' => self::copy('areas_options')]),
                self::row('coklu', 'days', true, ['choices' => self::copy('days_options')]),
                self::row('uzun-metin', 'letter'), $consent,
            ],
            'anket' => [
                self::row('puan', 'rating', true),
                self::row('olcek', 'recommend', more: ['low_label' => self::copy('recommend_low'), 'high_label' => self::copy('recommend_high')]),
                self::row('secim', 'source', more: ['choices' => self::copy('source_options')]),
                self::row('metin', 'source_other', more: ['when_field' => '3', 'when_rule' => 'esit',
                    'when_value' => (string) str(self::copy('source_options')[config('site.default_locale')])->afterLast("\n")]),
                self::row('uzun-metin', 'improve'),
            ],
            default => [],
        };

        return array_map(fn (array $row, int $index) => ['id' => $index + 1] + $row, $rows, array_keys($rows));
    }

    /** @return array<string, array<string, string>> şablonun başlığı ve düğmesi; diğer metinlerde ortak karşılıklar geçerlidir */
    public static function texts(string $template): array
    {
        return in_array($template, ['bos', 'iletisim'], true) ? [] : ['heading' => self::copy("heading_$template"), 'button' => self::copy('button')];
    }

    private static function row(string $type, string $text, bool $required = false, array $more = []): array
    {
        return ['type' => $type, 'label' => self::copy($text), 'required' => $required] + $more;
    }

    private static function contact(string $type, string $text, bool $required = false): array
    {
        return ['type' => $type, 'label' => Languages::copy("site.contact.$text")] + ($required ? ['required' => true] : []);
    }

    /** @return array<string, string> */
    private static function copy(string $key): array
    {
        return Languages::copy("forms.$key");
    }
}
