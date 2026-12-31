<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Yalnızca zorunlu kayıtlar. Örnek içerik için: php artisan site:demo */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SiteSettingSeeder::class);
    }
}
