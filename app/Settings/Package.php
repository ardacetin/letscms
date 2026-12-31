<?php

namespace App\Settings;

use App\Site\Release;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Panelden indirilip başka bir kuruluma yüklenebilen ayarlar. Siteye ait alanlar
 * (ad, iletişim, kimlikler, seçili sayfalar, görseller), gizli değerler ve ziyaretçi
 * kayıtları pakete girmez; yüklenen pakette bulunsalar da yok sayılırlar.
 */
class Package
{
    public const TYPE = 'site-ayar-paketi';

    /** Alanların anlamı eski paketi yanlış okutacak biçimde değişirse artırılır. */
    public const SCHEMA = 1;

    public function __construct(private readonly SectionRegistry $sections, private readonly Settings $settings) {}

    /** @return array<string, mixed> */
    public function export(): array
    {
        $content = [];

        foreach ($this->sections->all() as $key => $section) {
            $content[$key] = $this->portable($section, $this->settings->live($key));
        }

        return ['tur' => self::TYPE, 'sema' => self::SCHEMA, 'surum' => Release::current(), 'tarih' => now()->toDateString(), 'bolumler' => array_filter($content)];
    }

    /**
     * Paketi doğrular ve bu sitede yaratacağı taslakları hesaplar; hiçbir şey yazmaz.
     *
     * @return array{sections: array<string, array{content: array, changes: list<array>}>, warnings: list<string>}
     */
    public function inspect(string $json): array
    {
        $package = json_decode($json, true);

        if (! is_array($package) || ($package['tur'] ?? null) !== self::TYPE || ! is_array($package['bolumler'] ?? null)) {
            throw ValidationException::withMessages(['paket' => 'Bu dosya bir ayar paketi değil.']);
        }

        if (($package['sema'] ?? null) !== self::SCHEMA) {
            throw ValidationException::withMessages(['paket' => 'Paketin şema sürümü ('.json_encode($package['sema'] ?? null).') bu kurulumla uyumlu değil. Bu kurulum '.self::SCHEMA.'. şemayı okur.']);
        }

        $sections = $warnings = [];

        foreach ($package['bolumler'] as $key => $incoming) {
            $section = $this->sections->all()[$key] ?? null;

            if ($section === null || ! is_array($incoming)) {
                $warnings[] = "\"$key\" bölümü bu sürümde yok, atlandı.";

                continue;
            }

            $current = $this->settings->draft($key) ?? $this->settings->live($key);
            $known = $this->portable($section, $incoming);

            if ($unknown = array_diff(array_keys($incoming), array_keys($known))) {
                $warnings[] = $section->title().': taşınamayan veya tanınmayan alanlar atlandı ('.implode(', ', array_slice($unknown, 0, 6)).').';
            }

            foreach ($known as $name => $value) {
                $validator = $section->validator([$name => $value] + $current);

                // Tek alanı geçersiz olan paket bütünüyle reddedilmez; o alan mevcut hâlinde kalır.
                if (Arr::first($validator->errors()->keys(), fn (string $error) => $error === $name || str_starts_with($error, "$name.") || str_starts_with($error, "repeaters.$name."))) {
                    $warnings[] = $section->title().': "'.$section->fields()[$name]->label.'" bu sitede geçerli değil, mevcut değer korundu.';
                    unset($known[$name]);
                }
            }

            $content = $section->complete($known + $current);

            if ($changes = $section->changes($current, $content)) {
                $sections[$key] = ['content' => $content, 'changes' => $changes];
            }
        }

        return ['sections' => $sections, 'warnings' => $warnings];
    }

    private function portable(Section $section, array $content): array
    {
        $portable = array_filter($section->fields(), fn (Field $field) => $field->portable);

        return array_intersect_key($content, $portable);
    }
}
