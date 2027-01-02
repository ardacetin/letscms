<?php

namespace App\Http\Middleware;

use A17\Twill\Facades\TwillRoutes;
use App\Backup\AutoBackup;
use App\Forms\Entries;
use App\Panel\Navigation;
use App\Panel\PanelLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/** Paneli kullanıcının dilinde açar ve menüsünü kurar. */
class OpenPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        // Twill, panelin kök adresini kendi isteği saymaz.
        if (TwillRoutes::isTwillRequest() || $request->is(config('twill.admin_app_path'))) {
            // Panel PUT ve DELETE yerine "_method" taşıyan POST gönderir (twill.js). Bu değer içeriğe karışmaz.
            $request->setMethod($request->getMethod());
            $request->query->remove('_method');

            $user = Auth::guard('twill_users')->user();
            PanelLanguage::use($user?->language ?: config('twill.locale'));

            // Blok ve sayfa önizlemesi ziyaretçinin gördüğü sitedir; düğme ve etiketleri sitenin dilindedir.
            if ($request->routeIs('twill.*.preview')) {
                app()->setLocale(app()->getLocale());
            }

            // Parola bağlantısı, isteğin bildirdiği alan adına değil sitenin kendi adresine gider.
            if ($request->routeIs('twill.password.reset.email')) {
                URL::forceRootUrl(config('app.url'));
            }

            if ($user !== null) {
                app(Navigation::class)->build();
                app()->terminating(fn () => app(AutoBackup::class)->runIfDue());
                app()->terminating(fn () => app(Entries::class)->prune());
            }
        }

        return $next($request);
    }
}
