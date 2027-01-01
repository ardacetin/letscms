<?php

namespace App\Search;

use A17\Twill\Models\Block;
use App\Entries\EntryView;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;

/** Bir kaydın verilen dilde ziyaretçinin okuduğu metni. */
class SearchText
{
    public static function of(Page|Article|Entry $item, string $locale): string
    {
        $translation = $item->translate($locale);
        $blocks = $item->blocks->sortBy(fn (Block $block) => [(int) $block->parent_id, $block->position]);

        return self::join([
            $translation?->summary,
            ...$blocks->flatMap(fn (Block $block) => self::texts($block, $locale))->all(),
            $item instanceof Article ? $item->author_name : null,
            ...($item instanceof Entry ? EntryView::of($item)->searchable() : []),
        ]);
    }

    /** Çevrilebilen her blok alanı metindir; yeni bir blok ayrıca tanıtılmadan aranır. */
    private static function texts(Block $block, string $locale): array
    {
        return array_values(array_map(
            fn (array $value) => $value[$locale],
            array_filter((array) $block->content, fn (mixed $value) => is_array($value) && is_string($value[$locale] ?? null)),
        ));
    }

    /** @param list<?string> $parts */
    private static function join(array $parts): string
    {
        $html = implode(' ', array_filter($parts, filled(...)));
        $text = strip_tags((string) preg_replace('#<br\b[^>]*>|</(?:p|h[1-6]|li|ul|ol|td|th|tr|blockquote)>#i', ' $0', $html));

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5)));
    }
}
