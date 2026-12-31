<?php

namespace Tests\Support;

use App\Design\SiteDesign;
use App\Design\ThemeDefaults;
use App\Providers\SiteServiceProvider;
use App\Settings\ConsentPolicy;
use App\Settings\ConsentServices;
use App\Settings\Installer;
use App\Settings\Publisher;
use App\Settings\Runtime;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Site\Site;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

/** Testlerin tasarım seçimlerini ve siteye özel görünümleri denemesini sağlar. */
trait ChoosesDesigns
{
    private ?string $sites = null;

    /**
     * Seçimleri doğrulamadan yayındaki içeriğe yazar; eski sürümden kalmış veya
     * bozuk bir kaydı da deneyebilmek için.
     */
    protected function useDesign(array $look = [], array $services = [], array $categories = []): SiteDesign
    {
        foreach (['gorunum' => $look, 'entegrasyonlar' => $services, 'icerik' => $categories === [] ? [] : ['categories' => $categories]] as $section => $values) {
            $live = $values + app(SectionRegistry::class)->find($section)->defaults();
            DB::table('setting_sections')->where('key', $section)->update(['live' => json_encode($live)]);
        }

        app(Runtime::class)->refresh();

        return app(SiteDesign::class);
    }

    /**
     * Geçici bir site kurar ve kurulumu ona bağlar; ayarlar ilk kurulumdaki gibi site.json'dan gelir.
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

        foreach ([Site::class, SiteDesign::class, SectionRegistry::class, Settings::class, Runtime::class, ThemeDefaults::class, ConsentServices::class, ConsentPolicy::class, Publisher::class] as $shared) {
            $this->app->forgetInstance($shared);
        }

        (new SiteServiceProvider($this->app))->register();
        View::getFinder()->setPaths(config('view.paths'));
        View::flushFinderCache();

        DB::table('setting_sections')->delete();
        DB::table('setting_versions')->delete();
        app(Installer::class)->run();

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
