<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tasarım kütüphanesinde adlandırılıp yeniden kullanılan ayar grubu. */
class DesignPreset extends Model
{
    protected $fillable = ['name', 'content', 'user_name'];

    protected $casts = ['content' => 'array'];
}
