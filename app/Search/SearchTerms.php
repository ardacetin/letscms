<?php

namespace App\Search;

use Illuminate\Support\HtmlString;
use Normalizer;

/** Ziyaretçinin yazdığı sözcükler ve bunların metindeki karşılığı. */
final readonly class SearchTerms
{
    private const MAX = 8;

    /** @param list<string> $words yalnızca harf ve rakamdan oluşur */
    private function __construct(public string $query, public array $words) {}

    public static function from(mixed $query): self
    {
        $query = is_string($query) ? mb_substr(trim((string) preg_replace('/[\p{C}\s]+/u', ' ', mb_scrub($query))), 0, 100) : '';
        $words = array_unique(preg_split('/[^\p{L}\p{N}]+/u', self::fold($query), -1, PREG_SPLIT_NO_EMPTY));
        // Tek harf neredeyse her metinde geçer.
        $words = array_filter($words, fn (string $word) => mb_strlen($word) > 1);

        return new self($query, array_slice(array_values($words), 0, self::MAX));
    }

    /** "İĞDIR" ve "igdir" aynı metne iner; Türkçe karakter yazmayan ziyaretçi de sonuç bulur. */
    public static function fold(string $text): string
    {
        $text = mb_strtolower(strtr($text, ['İ' => 'i', 'I' => 'i', 'ı' => 'i']));
        $text = (string) preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($text, Normalizer::FORM_KD) ?: $text);

        return strtr($text, ['ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'đ' => 'd', 'ł' => 'l']);
    }

    /** Metnin ilk eşleşmenin çevresindeki bölümü. Bulunan sözcükler işaretlenir, metnin kendisi kaçırılarak basılır. */
    public function excerpt(string $text, int $length = 34): HtmlString
    {
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $found = array_filter($words, $this->matches(...));
        $start = max(0, min((array_key_first($found) ?? 0) - 10, count($words) - $length));
        $end = $start + $length;

        return new HtmlString(
            ($start > 0 ? '… ' : '')
            .implode(' ', array_map(fn (string $word) => $this->matches($word) ? '<mark>'.e($word).'</mark>' : e($word), array_slice($words, $start, $length)))
            .($end < count($words) ? ' …' : ''),
        );
    }

    private function matches(string $word): bool
    {
        $word = self::fold($word);

        foreach ($this->words as $term) {
            if (str_contains($word, $term)) {
                return true;
            }
        }

        return false;
    }
}
