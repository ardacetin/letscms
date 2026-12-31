<?php

namespace Database\Seeders;

use App\Settings\Installer;
use Illuminate\Database\Seeder;

/** Yalnızca zorunlu kayıtlar: ayar bölümleri ve ilk form. Örnek içerik için: php artisan site:demo */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(Installer::class)->run();
    }
}
