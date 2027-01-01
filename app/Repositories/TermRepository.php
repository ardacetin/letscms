<?php

namespace App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Term;
use App\Repositories\Concerns\TracksBulkEdits;

class TermRepository extends ModuleRepository
{
    use HandleSlugs;
    use HandleTranslations;
    use TracksBulkEdits;

    public function __construct(Term $model)
    {
        $this->model = $model;
    }

    /** Kategorinin taslağı olmaz; sitede kaydı varsa görünür. */
    public function prepareFieldsBeforeCreate(array $fields): array
    {
        return ['published' => true] + parent::prepareFieldsBeforeCreate($fields);
    }
}
