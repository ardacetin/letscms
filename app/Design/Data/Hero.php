<?php

namespace App\Design\Data;

use Carbon\CarbonInterface;

/** Açılış görünümlerinin hepsine giden veri. Boş alan boş dizi, boş metin veya null olur. */
final readonly class Hero
{
    /**
     * @param  array{label: string, url: string}|null  $link
     * @param  array<string, mixed>|null  $image  5:4 kırpım
     * @param  array<string, mixed>|null  $wide  16:9 kırpım; eski kayıtlarda $image ile aynıdır
     * @param  list<array<string, mixed>>  $gallery
     * @param  list<array{value: string, label: string}>  $facts
     * @param  list<array{title: string, text: string, picture: array<string, mixed>, link: ?array}>  $slides
     * @param  list<array{label: string, url: string}>  $links
     * @param  array{start: CarbonInterface, end: ?CarbonInterface, place: string, past: bool}|null  $event
     * @param  array{raised: float, goal: float, percent: int}|null  $campaign
     * @param  list<NewsItem>  $articles
     * @param  array{action: string, field: string}|null  $search
     */
    public function __construct(
        public string $title,
        public string $text = '',
        public ?array $link = null,
        public ?array $image = null,
        public ?array $wide = null,
        public array $gallery = [],
        public array $facts = [],
        public array $slides = [],
        public array $links = [],
        public ?array $event = null,
        public ?array $campaign = null,
        public array $articles = [],
        public ?array $search = null,
        public string $tag = 'h2',
    ) {}

    /** Başlık basamağı: birkaç satırı aşacak kadar uzun başlık bir boy küçülür. */
    public function titleSize(): string
    {
        return mb_strlen($this->title) > 80 ? 'type-heading' : 'type-title';
    }

    /** Uzun başlık dev puntoda sayfayı doldurur; o zaman bir küçük basamak kullanılır. */
    public function displaySize(int $limit = 48): string
    {
        return mb_strlen($this->title) > $limit ? 'type-title' : 'type-display';
    }
}
