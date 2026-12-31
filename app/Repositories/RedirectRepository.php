<?php

namespace App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Redirect;
use App\Repositories\Concerns\TracksBulkEdits;

class RedirectRepository extends ModuleRepository
{
    use HandleRevisions;
    use TracksBulkEdits;

    public function __construct(Redirect $model)
    {
        $this->model = $model;
    }
}
