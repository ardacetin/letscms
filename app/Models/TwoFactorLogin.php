<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kullanıcının iki aşamalı giriş kaydı. confirmed_at boşsa kurulum tamamlanmamıştır ve kod sorulmaz. */
class TwoFactorLogin extends Model
{
    protected $guarded = [];

    protected $hidden = ['secret', 'recovery_codes'];

    protected $casts = ['secret' => 'encrypted', 'recovery_codes' => 'array', 'last_step' => 'integer', 'confirmed_at' => 'datetime'];
}
