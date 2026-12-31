<?php

namespace App\Http\Middleware;

use A17\Twill\Facades\TwillRoutes;
use App\Panel\Navigation;
use App\Panel\PanelLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Paneli kullanıcının dilinde açar ve menüsünü kurar. */
class OpenPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        // Twill, panelin kök adresini kendi isteği saymaz.
        if (TwillRoutes::isTwillRequest() || $request->is(config('twill.admin_app_path'))) {
            $user = Auth::guard('twill_users')->user();
            PanelLanguage::use($user?->language ?: config('twill.locale'));

            // Blok ve sayfa önizlemesi ziyaretçinin gördüğü sitedir; düğme ve etiketleri sitenin dilindedir.
            if ($request->routeIs('twill.*.preview')) {
                app()->setLocale(app()->getLocale());
            }

            if ($user !== null) {
                app(Navigation::class)->build();
            }
        }

        return $next($request);
    }
}
