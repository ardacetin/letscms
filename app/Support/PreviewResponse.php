<?php

namespace App\Support;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Önizleme yanıtı: site içi bağlantılar önizlemede kalır, form göndermez ve
 * hiçbir dış adrese bağlanmaz. Kısıtı tarayıcının içerik güvenliği kuralı uygular.
 */
class PreviewResponse
{
    public static function address(string $path): string
    {
        return rtrim(route('twill.onizleme.sayfa', [], false), '/').($path === '/' ? '' : $path);
    }

    public static function make(View|BaseResponse $response): BaseResponse
    {
        if ($response instanceof RedirectResponse) {
            $target = parse_url($response->getTargetUrl());

            return redirect()->to(self::address($target['path'] ?? '/').(isset($target['query']) ? '?'.$target['query'] : ''));
        }

        $response = $response instanceof View ? new Response($response->render()) : $response;

        return self::restrict($response->setContent(self::rewrite((string) $response->getContent())));
    }

    /** Vite geliştirme sunucusu açıkken dosyaları başka kapıdan gelir. */
    public static function restrict(BaseResponse $response): BaseResponse
    {
        $dev = Vite::isRunningHot() ? ' '.rtrim((string) file_get_contents(Vite::hotFile())) : '';

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'none'", "script-src 'self' 'unsafe-inline'$dev", "style-src 'self' 'unsafe-inline'$dev", "img-src 'self' data:",
            "font-src 'self'$dev", 'connect-src '.($dev === '' ? "'none'" : trim($dev.' ws:')), "form-action 'none'", "frame-src 'none'", "frame-ancestors 'self'", "base-uri 'none'",
        ]));
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    private static function rewrite(string $html): string
    {
        $base = preg_quote(rtrim((string) config('app.url'), '/'), '#');

        return (string) preg_replace_callback(
            '#(<a\b[^>]*?\shref=")(?:'.$base.')?(/(?!/)[^"\#?]*|)(["\#?])#i',
            fn (array $match) => $match[2] === '' || SitePath::isReserved($match[2]) ? $match[0] : $match[1].self::address($match[2]).$match[3],
            $html,
        );
    }
}
