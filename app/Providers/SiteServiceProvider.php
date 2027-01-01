<?php

namespace App\Providers;

use A17\Twill\Services\MediaLibrary\Glide;
use App\Backup\AutoBackup;
use App\Backup\Backups;
use App\Backup\SiteReset;
use App\Design\DesignRegistry;
use App\Design\SiteDesign;
use App\Design\ThemeDefaults;
use App\Entries\Types;
use App\Forms\Entries;
use App\Install\Installation;
use App\Media\Images;
use App\Settings\ConsentPolicy;
use App\Settings\ConsentServices;
use App\Settings\Installer;
use App\Settings\Runtime;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Site\Site;
use App\Webhook\Outbox;
use App\WordPress\Files as WordPressFiles;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** Kurulumun tek sitesi ve panelden yönetilen ayarları. */
class SiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Site::class, fn () => new Site(
            config('site.key'),
            config('site.path'),
            config('site.default_locale'),
        ));

        foreach ([SectionRegistry::class, Settings::class, Runtime::class, ThemeDefaults::class, ConsentServices::class, ConsentPolicy::class, Outbox::class, Types::class] as $shared) {
            $this->app->singleton($shared);
        }

        $this->app->singletonIf(Installation::class, fn () => new Installation(storage_path('app/kurulum.json')));

        $backups = storage_path('app/private/yedekler');
        $this->app->when(Backups::class)->needs('$directory')->give($backups);
        $this->app->when(AutoBackup::class)->needs('$status')->give($backups.'/otomatik.json');

        $this->app->when(WordPressFiles::class)->needs('$directory')->give(storage_path('app/private/wordpress-aktarim'));

        $this->app->when(SiteReset::class)->needs('$directories')->give(fn () => [
            config('filesystems.disks.twill_media_library.root'), config('filesystems.disks.twill_file_library.root'),
            config('twill.glide.cache').'/'.config('twill.glide.cache_path_prefix'), storage_path('app/private/form-dosyalari'), storage_path('app/private/wordpress-aktarim'),
        ]);
        $this->app->when(Entries::class)->needs('$directory')->give(storage_path('app/private/form-dosyalari'));

        $this->app->bind(Glide::class, Images::class);

        // SSH'sız kurulumda web kökü uygulamanın dışındadır; bağlantı kurulmaz, medya doğrudan orada durur.
        if (! is_dir(base_path('public'))) {
            foreach (['filesystems.disks.public.root', 'filesystems.disks.twill_media_library.root', 'filesystems.disks.twill_file_library.root', 'twill.glide.source'] as $path) {
                config([$path => str_replace(storage_path('app/public'), public_path('storage'), (string) config($path))]);
            }
        }

        // Runtime, ayarlar değiştiğinde bu nesneyi yeniden kurdurur.
        $this->app->singleton(SiteDesign::class, fn () => SiteDesign::fromSettings(
            $this->app->make(Settings::class),
            $this->app->make(DesignRegistry::class),
            $this->app->make(SectionRegistry::class)->find('gorunum'),
        ));

        $site = $this->app->make(Site::class);

        // Geçersiz anahtarda konsol komutları (composer, site:check) çalışmaya devam
        // eder; web istekleri EnsureValidSite tarafından 503 ile durdurulur.
        if (! $site->isValid()) {
            return;
        }

        config([
            'translatable.locales' => $site->locales(),
            // Siteye özel görünüm varsa o, yoksa ortak görünüm kullanılır.
            'view.paths' => [
                ...(is_dir($site->path('views')) ? [$site->path('views')] : []),
                resource_path('views'),
            ],
        ]);
    }

    public function boot(): void
    {
        // Yeni kurulumda ve yeni ayar bölümü getiren sürümde eksik bölümler dolar.
        Event::listen(function (MigrationsEnded|NoPendingMigrations $event) {
            if ($event->method === 'up') {
                $this->app->make(Installer::class)->run();
            }
        });

        // Web istekleri ayarları ApplySiteSettings ile alır.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests() && $this->app->make(Site::class)->isValid()) {
            $this->app->booted(fn () => $this->app->make(Runtime::class)->apply());
        }
    }
}
