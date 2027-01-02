<?php

use A17\Twill\Facades\TwillRoutes;
use App\Http\Middleware\ApplySiteSettings;
use App\Http\Middleware\AuthorizePanel;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureValidSite;
use App\Http\Middleware\OpenPanel;
use App\Http\Middleware\RequireSecondStep;
use App\Http\Middleware\RunDueWork;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServeImages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([SecurityHeaders::class, EnsureValidSite::class, EnsureInstalled::class, ServeImages::class, ApplySiteSettings::class]);
        $middleware->append(RunDueWork::class);
        $middleware->appendToGroup('web', [OpenPanel::class, RequireSecondStep::class, AuthorizePanel::class]);
        // Ziyaretçinin tarayıcısındaki betik yazar ve okur.
        $middleware->encryptCookies(except: ['tercih_*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson() || $request->is('api/*'));

        // Yanlış girilen parola ve giriş kodu, form yeniden açılsın diye oturuma yazılmaz.
        $exceptions->dontFlash(['parola', 'kod']);

        // Twill formu doğrulama hatalarını alan adına göre düz bir listede bekler.
        $exceptions->render(fn (ValidationException $e, Request $request) => TwillRoutes::isTwillRequest() && $request->expectsJson()
            ? response()->json($e->errors(), $e->status)
            : null);

        // Twill, panelde görünümü olmayan durum kodlarında (ör. 405) 500 üretir.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $code = $e->getStatusCode();

            if (! TwillRoutes::isTwillRequest() || View::exists("twill::errors.$code")) {
                return null;
            }

            $message = Response::$statusTexts[$code] ?? 'Error';

            return $request->expectsJson()
                ? response()->json(['message' => $message], $code, $e->getHeaders())
                : response($message, $code, ['Content-Type' => 'text/plain'] + $e->getHeaders());
        });
    })->create();

// SSH'sız kurulumda web kökü uygulamanın yanındadır; index.php'den geçmeyen artisan da onu kullanır.
// Kök her panelde aynı adı taşımaz: cPanel ve Hostinger'da public_html, Plesk'te httpdocs.
if (! is_dir($app->basePath('public'))) {
    $roots = ['public_html', 'httpdocs', ...array_map('basename', glob(dirname($app->basePath()).'/*', GLOB_ONLYDIR) ?: [])];

    foreach ($roots as $root) {
        if (is_file(dirname($app->basePath())."/$root/build/site.json")) {
            $app->usePublicPath(dirname($app->basePath())."/$root");
            break;
        }
    }
}

return $app;
