<?php

namespace Tests\Support;

use App\Design\DesignRegistry;
use App\Design\SiteDesign;
use App\Providers\SiteServiceProvider;
use App\Site\Site;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

/** Testlerin site.json seçimlerini ve siteye özel görünümleri denemesini sağlar. */
trait ChoosesDesigns
{
    private ?string $sites = null;

    protected function useDesign(array $design = [], array $services = [], array $categories = []): SiteDesign
    {
        return $this->app->instance(SiteDesign::class, new SiteDesign(
            app(DesignRegistry::class), $design, $services, $categories,
        ));
    }

    /**
     * Geçici bir site kurar ve kurulumu ona bağlar.
     *
     * @param  array<string, string>  $views  views/ altındaki dosya => içerik
     */
    protected function useSite(string $key, array $definition = [], array $views = []): Site
    {
        $this->sites ??= sys_get_temp_dir().'/siteler-'.uniqid();
        File::ensureDirectoryExists("$this->sites/$key/views");
        File::put("$this->sites/$key/site.json", json_encode(['key' => $key, 'locales' => ['tr', 'en']] + $definition));

        foreach ($views as $file => $content) {
            File::ensureDirectoryExists(dirname("$this->sites/$key/views/$file"));
            File::put("$this->sites/$key/views/$file", $content);
        }

        config(['site.key' => $key, 'site.path' => $this->sites]);
        $this->app->forgetInstance(Site::class);
        $this->app->forgetInstance(SiteDesign::class);
        (new SiteServiceProvider($this->app))->register();
        View::getFinder()->setPaths(config('view.paths'));
        View::flushFinderCache();

        return app(Site::class);
    }

    protected function tearDown(): void
    {
        if ($this->sites !== null) {
            File::deleteDirectory($this->sites);
        }

        parent::tearDown();
    }
}
