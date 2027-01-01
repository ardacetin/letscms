<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ziyaretçinin açmak isteyip bulamadığı adres. Kayıtları App\Support\MissingPages yazar. */
class MissingPage extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
}
