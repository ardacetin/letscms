<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettingVersion extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['content' => 'array', 'changes' => 'array'];
}
