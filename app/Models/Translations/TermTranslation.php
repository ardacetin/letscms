<?php

namespace App\Models\Translations;

use A17\Twill\Models\Model;
use App\Models\Term;

class TermTranslation extends Model
{
    protected $baseModuleModel = Term::class;
}
