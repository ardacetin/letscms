<?php

namespace App\Http\Middleware;

use A17\Twill\Facades\TwillRoutes;
use App\Panel\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Parolasını giren ama kodunu girmeyen kullanıcıya panelin hiçbir ucunu açmaz. Oturumu
 * parola ekranının mı, parola sıfırlama bağlantısının mı açtığı fark etmez.
 */
class RequireSecondStep
{
    public function __construct(private readonly TwoFactor $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('twill_users')->user();
        $panel = $request->routeIs('twill.*') || TwillRoutes::isTwillRequest() || $request->is(config('twill.admin_app_path'));

        if ($user === null || ! $panel || $request->routeIs('twill.logout')) {
            return $next($request);
        }

        if (! $this->twoFactor->passed($request, $user)) {
            return $request->routeIs('twill.giris-dogrula.*') ? $next($request) : $this->stop($request, 'twill.giris-dogrula.form', __('Önce giriş kodunuzu yazın.'));
        }

        if ($this->twoFactor->required($user) && ! $this->twoFactor->enabled($user) && ! $request->routeIs('twill.iki-asama.index', 'twill.iki-asama.enable')) {
            return $this->stop($request, 'twill.iki-asama.index', __('Önce iki aşamalı girişi kurun.'));
        }

        return $next($request);
    }

    private function stop(Request $request, string $route, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        // Koddan sonra kullanıcı açmak istediği ekrana döner.
        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route($route);
    }
}
