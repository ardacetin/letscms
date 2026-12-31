<?php

namespace App\Repositories\Concerns;

use A17\Twill\Models\Contracts\TwillModelContract;
use App\Search\SiteSearch;

/** Kaydedilen içeriğin arama metnini düşürür; yalnızca blok değiştiğinde kaydın tarihi ilerlemez. */
trait ForgetsSearchText
{
    public function afterSaveForgetsSearchText(TwillModelContract $model, array $fields): void
    {
        SiteSearch::forget($model);
    }

    public function afterDeleteForgetsSearchText(TwillModelContract $object): void
    {
        SiteSearch::forget($object);
    }
}
