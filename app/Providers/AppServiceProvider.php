<?php

namespace App\Providers;

use App\Design\Data\Chrome;
use App\Design\SiteDesign;
use App\Models\Article;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Support\SiteUrls;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Katalog\CatalogServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteUrls::class);

        // Yerel tasarım kataloğu; müşteri paketinde ne dizini ne sınıfı vardır.
        if ($this->app->environment('local') && class_exists(CatalogServiceProvider::class)) {
            $this->app->register(CatalogServiceProvider::class);
        }
    }

    public function boot(): void
    {
        // Veritabanında sınıf adı yerine kısa ad saklanır.
        Relation::morphMap([
            'pages' => Page::class,
            'articles' => Article::class,
            'menus' => Menu::class,
            'siteSettings' => SiteSetting::class,
            'redirects' => Redirect::class,
        ]);

        // Ortak yerleşimin ve sayfa görünümlerinin her zaman ihtiyaç duyduğu nesneler.
        View::composer(['site.*', 'errors.page'], fn (ViewContract $view) => $view->with([
            'settings' => SiteSetting::current(),
            'design' => app(SiteDesign::class),
            'site' => Chrome::current($view->getData()['alternates'] ?? []),
            'urls' => app(SiteUrls::class),
            'locale' => app()->getLocale(),
            'preview' => $view->getData()['preview'] ?? false,
            'alternates' => $view->getData()['alternates'] ?? [],
        ]));

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinutes(
            10,
            config('site.contact.rate_limit'),
        )->by('contact|'.$request->ip()));

        Password::defaults(fn () => Password::min(12)->letters()->numbers());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
