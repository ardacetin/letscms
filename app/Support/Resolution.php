<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;

/** Bir yolun karşılık geldiği yayındaki kayıt ve kaydın güncel adresi. */
class Resolution
{
    public function __construct(
        public readonly Page|Article|Entry|Type $item,
        public readonly string $locale,
        public readonly string $path,
    ) {}
}
