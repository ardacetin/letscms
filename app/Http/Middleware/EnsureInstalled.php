<?php

namespace App\Http\Middleware;

use App\Http\Controllers\InstallController;
use App\Install\EnvFile;
use App\Install\Installation;
use App\Panel\PanelLanguage;
use Closure;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\TokenMismatchException;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kurulum bitmeden gelen istekleri kurulum ekranına götürür. Rota tanımlamaz: kurulum
 * bitince ekran tamamen kalkar ve /kurulum adresi sayfalar için serbest kalır.
 */
class EnsureInstalled
{
    public const PATH = 'kurulum';

    public function __construct(private readonly Installation $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up') || $this->installation->ready()) {
            return $next($request);
        }

        $language = $request->input('dil');
        $language = is_string($language) && isset(PanelLanguage::NAMES[$language]) ? $language : $request->getPreferredLanguage(array_keys(PanelLanguage::NAMES));
        app()->setLocale($language);
        config(['site.panel_language' => $language]);

        if (! $request->is(self::PATH)) {
            return $request->isMethodSafe() && ! $request->expectsJson()
                // redirect() şifreli oturumu açar; ilk istekte APP_KEY henüz yoktur.
                ? new RedirectResponse(url(self::PATH), headers: ['Cache-Control' => 'no-store'])
                : response(__('Kurulum tamamlanmadı.'), 503, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        if (blank(config('app.key'))) {
            $key = 'base64:'.base64_encode(random_bytes(32));

            if (! EnvFile::write(['APP_KEY' => $key])) {
                return response()->view('kurulum.anahtar', ['key' => $key], 503, ['Cache-Control' => 'no-store']);
            }

            config(['app.key' => $key]);
        }

        try {
            return (new Pipeline(app()))
                ->send($request)
                ->through([EncryptCookies::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
                ->then(fn (Request $request) => app(InstallController::class)($request));
        } catch (TokenMismatchException) {
            // Ortak hata sayfası tablolara ihtiyaç duyar; form yeni bir oturumla baştan açılır.
            return redirect(self::PATH);
        }
    }
}
