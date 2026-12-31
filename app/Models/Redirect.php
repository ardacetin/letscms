<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Model;
use App\Panel\TracksEdits;

class Redirect extends Model
{
    use HasRevisions;
    use TracksEdits;

    protected $fillable = ['published', 'from_path', 'to_path'];
}
