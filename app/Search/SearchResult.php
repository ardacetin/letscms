<?php

namespace App\Search;

use Carbon\CarbonInterface;
use Illuminate\Support\HtmlString;

/** Sonuç sayfasındaki tek satır. */
final readonly class SearchResult
{
    public function __construct(
        public HtmlString $title,
        public string $url,
        public HtmlString $excerpt,
        public string $type,
        public ?CarbonInterface $date = null,
    ) {}
}
