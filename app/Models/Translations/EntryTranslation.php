<?php

namespace App\Models\Translations;

use A17\Twill\Models\Model;
use App\Models\Entry;

class EntryTranslation extends Model
{
    protected $baseModuleModel = Entry::class;
}
