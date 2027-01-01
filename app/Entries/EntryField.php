<?php

namespace App\Entries;

use App\Enums\EntryFieldType;

/** İçerik türünün tek bir özel alanı; tür tanımındaki satırın okunur hâli. */
final class EntryField
{
    /** Kaydın verisindeki veya medya bağlantısındaki değişmez ad. */
    public readonly string $name;

    /** @param list<self> $children tekrarlanan grubun alanları */
    public function __construct(
        public readonly int $id,
        public readonly EntryFieldType $type,
        private readonly array $row,
        public readonly array $children = [],
    ) {
        $this->name = match ($type) {
            EntryFieldType::Image, EntryFieldType::Gallery => 'gorsel_',
            EntryFieldType::Document => 'belge_',
            default => 'alan_',
        }.$id;
    }

    /** Yazılmamış çeviri varsayılan dildekine döner. */
    public function label(?string $locale = null): string
    {
        return $this->text('label', $locale);
    }

    public function unit(): string
    {
        return $this->type === EntryFieldType::Number ? $this->text('unit') : '';
    }

    public function help(): string
    {
        return trim((string) ($this->row['help'] ?? ''));
    }

    public function is(string $flag): bool
    {
        return (bool) ($this->row[$flag] ?? false);
    }

    public function related(): int
    {
        return (int) ($this->row['related'] ?? 0);
    }

    /** Kaydedilen değer, seçeneğin varsayılan dildeki yazılışıdır. @return list<string> */
    public function options(?string $locale = null): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/u', (string) ($this->row['choices'][$locale ?? config('site.default_locale')] ?? '')))));
    }

    /** Seçeneğin geçerli dildeki karşılığı; listeden silinmiş seçenek yazıldığı gibi kalır. */
    public function option(string $value): string
    {
        $index = array_search($value, $this->options(), true);
        $translated = $this->options(app()->getLocale());

        return $index !== false && count($translated) === count($this->options()) ? $translated[$index] : $value;
    }

    private function text(string $key, ?string $locale = null): string
    {
        return trim((string) ($this->row[$key][$locale ?? app()->getLocale()] ?? '')) ?: trim((string) ($this->row[$key][config('site.default_locale')] ?? ''));
    }
}
