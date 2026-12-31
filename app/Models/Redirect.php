<?php

namespace App\Models;

use A17\Twill\Models\Model;

class Redirect extends Model
{
    protected $fillable = ['published', 'from_path', 'to_path'];
}
