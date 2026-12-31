<?php

namespace App\Providers;

use App\Site\Site;
use Illuminate\Support\ServiceProvider;

class SiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Site::class, fn () => new Site(
            config('site.key'),
            config('site.path'),
            config('site.default_locale'),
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
}
