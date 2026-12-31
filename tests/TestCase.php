<?php

namespace Tests;

use A17\Twill\TwillBlocks;
use App\Install\Installation;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Sınama istemcisi kendiliğinden İngilizce ister; panelin ve API'nin asıl dili Türkçedir.
        $this->withHeader('Accept-Language', 'tr');
        $this->withoutVite();
        Storage::fake('twill_media_library');
    }

    /** Sayfanın istediği dosyaları derlemeden gösterir; testler public/build dizinine bağlı değildir. */
    protected function showAssets(): void
    {
        $this->withVite();
        $hot = storage_path('framework/testing/vite');
        file_put_contents($hot, 'https://dosya.test');
        Vite::useHotFile($hot);
    }

    /** RefreshDatabase tabloları siler; bu denetim ondan önce çalışır. */
    public function createApplication(): Application
    {
        // Twill bu listeleri süreç boyunca statik tutar; her test yeni uygulama kurar.
        TwillBlocks::$dynamicRepeaters = [];
        TwillBlocks::$loadedDynamicRepeaters = [];

        $app = parent::createApplication();
        $database = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Testler yalnızca adı _test ile biten veritabanında çalışır. Bağlı olan: \"$database\"");
        }

        // Kurulum ekranını yalnızca InstallScreenTest açar.
        $marker = storage_path('framework/testing/kurulum.json');
        is_dir(dirname($marker)) || mkdir(dirname($marker), 0755, true);
        $app->instance(Installation::class, tap(new Installation($marker))->markReady());

        return $app;
    }
}
