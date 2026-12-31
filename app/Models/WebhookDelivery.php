<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookDelivery extends Model
{
    public const STATUSES = [
        'bekliyor' => 'Yeniden denenecek', 'gitti' => 'Teslim edildi', 'olmadi' => 'Teslim edilemedi', 'yerel' => 'Hazırlandı, gönderilmedi (canlı değil)',
    ];

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'next_attempt_at' => 'datetime'];
}
