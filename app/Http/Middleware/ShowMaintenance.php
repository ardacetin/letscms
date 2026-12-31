<?php

namespace App\Http\Middleware;

use App\Settings\Settings;
use App\Support\ContentResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Bakım modunda ziyaretçiye erişim mesajını verir; panel kullanıcısı siteyi görür. */
class ShowMaintenance
{
    public function __construct(private readonly Settings $settings, private readonly ContentResolver $content) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->settings->get('genel.maintenance') || Auth::guard('twill_users')->check()) {
            return $next($request);
        }

        app()->setLocale($this->content->splitLocale($request->getPathInfo())[0]);

        return response(view('errors.maintenance', [
            'title' => $this->settings->textOrDefault('genel.maintenance_title'),
            'text' => $this->settings->textOrDefault('genel.maintenance_text'),
        ]), 503, ['Retry-After' => '1800', 'Cache-Control' => 'no-store']);
    }
}
