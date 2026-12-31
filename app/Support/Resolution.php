<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Page;

/** Bir yolun karşılık geldiği yayındaki kayıt ve kaydın güncel adresi. */
class Resolution
{
    public function __construct(
        public readonly Page|Article $item,
        public readonly string $locale,
        public readonly string $path,
    ) {}
}
