<?php

namespace App\Providers;

use A17\Twill\Repositories\BlockRepository as TwillBlockRepository;
use App\Design\Data\Chrome;
use App\Design\SiteDesign;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Form;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SettingSection;
use App\Models\Term;
use App\Models\Type;
use App\Repositories\BlockRepository;
use App\Settings\Settings;
use App\Support\SiteUrls;
use App\Tools\SiteTools;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteUrls::class);
        $this->app->bind(TwillBlockRepository::class, BlockRepository::class);
    }

    public function boot(): void
    {
        // Site görünümü kendi dilini seçince içerik dili yeniden onu izler (PanelLanguage).
        Event::listen(LocaleUpdated::class, fn () => config(['translatable.locale' => null]));

        // Veritabanında sınıf adı yerine kısa ad saklanır.
        Relation::morphMap([
            'pages' => Page::class,
            'articles' => Article::class,
            'redirects' => Redirect::class,
            'forms' => Form::class,
            'types' => Type::class,
            'entries' => Entry::class,
            'terms' => Term::class,
            'settingSections' => SettingSection::class,
        ]);

        // Ortak yerleşimin ve sayfa görünümlerinin her zaman ihtiyaç duyduğu nesneler.
        View::composer(['site.*', 'errors.page'], function (ViewContract $view) {
            $data = $view->getData();
            $settings = app(Settings::class);
            // Paneldeki önizlemede kayıt bir form da olabilir.
            $item = ($data['item'] ?? null) instanceof Form ? null : $data['item'] ?? null;
            $preview = ($data['preview'] ?? false) || $settings->isPreview();

            $view->with([
                'settings' => $settings,
                'design' => app(SiteDesign::class),
                'site' => Chrome::current($data['alternates'] ?? []),
                'tools' => app(SiteTools::class)->for($item, $preview),
                'urls' => app(SiteUrls::class),
                'locale' => app()->getLocale(),
                'preview' => $preview,
                'alternates' => $data['alternates'] ?? [],
            ]);
        });

        // Eksik doldurulan form gönderim hakkından düşmez; onun ayrı ve daha geniş bir sınırı vardır.
        RateLimiter::for('form', fn (Request $request) => [
            Limit::perMinutes(10, config('site.contact.rate_limit') * 6)->by('form-istek|'.$request->ip()),
            Limit::perMinutes(10, config('site.contact.rate_limit'))->by('form|'.$request->ip())
                ->after(fn (Response $response) => ! ($response->exception ?? null) instanceof ValidationException),
        ]);

        // IP yalnızca bir dakikalık sayaçta, özet olarak durur; tercih kaydına yazılmaz.
        RateLimiter::for('tercih', fn (Request $request) => Limit::perMinute(20)->by('tercih|'.sha1($request->ip().config('app.key'))));

        // Yapay zekâ servisi site sahibinin hesabından ücretlidir.
        RateLimiter::for('yapay-zeka', fn (Request $request) => Limit::perMinute(30)->by('yapay-zeka|'.$request->user('twill_users')?->id)
            ->response(fn () => response()->json(['message' => __('Çok sık istek gönderildi. Bir dakika bekleyip yeniden deneyin.')], 429)));

        Password::defaults(fn () => Password::min(12)->letters()->numbers());
    }
}
