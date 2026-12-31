<?php

namespace Tests;

use A17\Twill\TwillBlocks;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('twill_media_library');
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

        return $app;
    }
}
