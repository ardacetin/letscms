<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kimin ne zaman hangi ayarı değiştirdiği. Yalnızca alan adları yazılır, değer yazılmaz. */
class SettingLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'taslak' => 'Taslak kaydedildi',
        'yayin' => 'Yayımlandı',
        'taslak-sil' => 'Taslak silindi',
        'varsayilan' => 'Varsayılanlar taslağa alındı',
        'geri-al' => 'Önceki sürüm taslağa alındı',
        'ice-aktar' => 'Ayar paketi taslağa alındı',
        'uygula' => 'Tasarım taslağa uygulandı',
        'gizli-deger' => 'Gizli değer değiştirildi',
        'kayit-sil' => 'Süresi dolan tercih kayıtları silindi',
        'anahtar-ac' => 'API anahtarı açıldı',
        'anahtar-iptal' => 'API anahtarı iptal edildi',
        'kurulum' => 'İlk kurulum',
    ];

    protected $guarded = [];

    protected $casts = ['fields' => 'array'];
}
