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

        self::allowMemory();

        // Panel önizlemede adresin sonuna değersiz "no-cache" ekler; imzaya girmez.
        $request->query->replace(array_filter($request->query->all(), fn (mixed $value) => $value !== '' && $value !== null));

        try {
            return app()->call([app(GlideController::class), '__invoke'], ['path' => substr($request->decodedPath(), strlen($base))]);
        } catch (SignatureException|FileNotFoundException) {
            return response('', 404, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
        }
    }

    /** Büyük fotoğrafı küçültmek için hostinglerin varsayılanı olan 128M yetmez. */
    private static function allowMemory(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && $limit < 256 * 1024 * 1024 && function_exists('ini_set')) {
            @ini_set('memory_limit', '256M');
        }
    }
}
