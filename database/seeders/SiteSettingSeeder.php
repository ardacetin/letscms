<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/** Ayar kaydı yoksa Twill panel ilk açıldığında bu sınıfı çağırır. */
class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (SiteSetting::query()->doesntExist()) {
            SiteSetting::query()->create(['name' => config('app.name'), 'published' => true]);
        }
    }
}
