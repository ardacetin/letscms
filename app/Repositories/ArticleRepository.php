<?php

namespace App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Article;
use App\Repositories\Concerns\CopiesContent;
use App\Repositories\Concerns\ForgetsSearchText;
use App\Repositories\Concerns\TracksBulkEdits;

class ArticleRepository extends ModuleRepository
{
    use CopiesContent;
    use ForgetsSearchText;
    use HandleBlocks;
    use HandleMedias;
    use HandleRevisions;
    use HandleSlugs;
    use HandleTranslations;
    use TracksBulkEdits;

    public function __construct(Article $model)
    {
        $this->model = $model;
    }
}
