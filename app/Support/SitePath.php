<?php

namespace App\Support;

use App\Site\Site;

/** Site içi yolların tek biçime getirilmesi ve ayrılmış yolların denetimi. */
class SitePath
{
    /**
     * "/eski-sayfa/" ve "eski-sayfa" değerlerini "/eski-sayfa" yapar.
     * Dış adres, betik şeması veya bozuk yol için null döner.
     */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        // Şema (https:, javascript:), protokolsüz dış adres (//site) ve ters bölü.
        if ($value === '' || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $value) || str_starts_with($value, '//')) {
            return null;
        }

        $path = rawurldecode((string) preg_replace('/[?#].*$/s', '', $value));

        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $path) || str_contains($path, '//')) {
            return null;
        }

        $segments = array_filter(explode('/', $path), fn (string $segment) => $segment !== '');

        if (array_intersect($segments, ['.', '..']) !== []) {
            return null;
        }

        return '/'.implode('/', $segments);
    }

    /** Panel, dosya ve sistem yolları içerik adresi ya da yönlendirme olamaz. */
    public static function isReserved(string $path): bool
    {
        $first = mb_strtolower(explode('/', ltrim($path, '/'))[0]);

        return in_array($first, self::reservedSegments(), true);
    }

    /** @return list<string> */
    public static function reservedSegments(): array
    {
        return array_values(array_unique(array_filter([
            ...config('site.reserved_segments', []),
            explode('/', (string) config('twill.admin_app_path'))[0],
        ])));
    }

    /** İçerik adreslerinde kullanılamayan sözcükler: ayrılmış yollar ve dil ön ekleri. */
    public static function reservedSlugs(): array
    {
        return [...self::reservedSegments(), ...app(Site::class)->locales()];
    }
}
