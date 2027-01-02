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
        'iki-asama-ac' => 'İki aşamalı giriş açıldı',
        'iki-asama-kapat' => 'İki aşamalı giriş kapatıldı',
        'iki-asama-sifirla' => 'İki aşamalı giriş yönetici tarafından sıfırlandı',
        'yedek-al' => 'Yedek alındı',
        'yedek-yukle' => 'Bilgisayardan yedek yüklendi',
        'yedek-indir' => 'Yedek indirildi',
        'yedek-geri' => 'Yedek geri yüklendi',
        'yedek-sil' => 'Yedek silindi',
        'sifirla' => 'Site sıfırlandı',
        'yanit-indir' => 'Form yanıtları CSV olarak indirildi',
        'yanit-sil' => 'Form yanıtları silindi',
        'wordpress-basla' => 'WordPress aktarımı başladı',
        'wordpress-bitti' => 'WordPress aktarımı bitti',
        'wordpress-yenile' => 'WordPress sayfalarının tasarımı yeniden alındı',
        'wordpress-birak' => 'WordPress aktarımı yarıda bırakıldı',
        'kurulum' => 'İlk kurulum',
    ];

    protected $guarded = [];

    protected $casts = ['fields' => 'array'];
}
