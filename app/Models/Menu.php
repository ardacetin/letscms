<?php

namespace App\Models;

use A17\Twill\Models\Model;

class Menu extends Model
{
    protected $fillable = ['published', 'title', 'items'];

    protected $casts = ['items' => 'array'];
}
