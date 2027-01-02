<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use App\Design\SiteDesign;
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

    public function getFormFields(TwillModelContract $object): array
    {
        return $this->known(parent::getFormFields($object));
    }

    /** Silinen kategori seçili kalırsa haberin bütün kayıtları reddedilirdi. */
    public function known(array $fields): array
    {
        if (filled($fields['category'] ?? null) && ! isset(app(SiteDesign::class)->categories()[$fields['category']])) {
            $fields['category'] = null;
        }

        return $fields;
    }
}
