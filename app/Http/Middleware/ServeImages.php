<?php

namespace App\Http\Middleware;

use A17\Twill\Http\Controllers\Front\GlideController;
use Closure;
use Illuminate\Http\Request;
use League\Glide\Filesystem\FileNotFoundException;
use League\Glide\Signatures\SignatureException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Görseli veritabanına ve oturuma uğramadan verir. Çok görselli sayfada tarayıcı onlarca isteği birlikte
 * açar; her biri ayrı bağlantı kurunca paylaşımlı hostingin sınırı dolar ve görsellerin bir bölümü 500 döner.
 */
class ServeImages
{
    public function handle(Request $request, Closure $next): Response
    {
        $base = trim((string) config('twill.glide.base_path', 'img'), '/').'/';

        if (! $request->isMethodSafe() || ! str_starts_with($request->path(), $base)) {
            return $next($request);
        }

        try {
            return app()->call([app(GlideController::class), '__invoke'], ['path' => substr($request->decodedPath(), strlen($base))]);
        } catch (SignatureException|FileNotFoundException) {
            return response('', 404, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
        }
    }
}
