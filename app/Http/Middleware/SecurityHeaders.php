<?php

namespace App\Http\Middleware;

use App\Settings\ConsentServices;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/** Bütün yanıtların tarayıcı güvenliği başlıkları. Kendi kuralını koyan yanıt (önizleme) değişmez. */
class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add(array_diff_key(self::HEADERS, array_filter(self::HEADERS, $response->headers->has(...), ARRAY_FILTER_USE_KEY)));

        if (! $response->headers->has('Content-Security-Policy')) {
            $scripts = $request->attributes->get('script-policy');
            $response->headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'".($scripts ? "; script-src $scripts" : ''));
        }

        // Alt alan adları başka sunucularda olabilir; kural yalnızca bu alan adını kapsar.
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // PHP sürümünü duyurmasın.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }

    /**
     * Site sayfasında yalnızca bizim yazdığımız betikler çalışır. Google Tag Manager
     * kapsayıcısının ne yükleyeceği bilinmediği için o açıkken betik kuralı konmaz.
     */
    public static function restrictScripts(): void
    {
        if (app(ConsentServices::class)->find('gtm') !== null) {
            return;
        }

        // İkinci bölüm, 'strict-dynamic' bilmeyen eski tarayıcılar içindir; yeniler onu yok sayar.
        request()->attributes->set('script-policy', "'nonce-".Vite::useCspNonce()."' 'strict-dynamic' 'self' https:");
    }
}
