<?php

namespace App\Site;

/** Dağıtım paketindeki release.json ve derleme damgası (public/build/site.json). */
class Release
{
    public static function manifest(): ?array
    {
        return self::read(base_path('release.json'));
    }

    public static function build(): ?array
    {
        return self::read(public_path('build/site.json'));
    }

    /** Kurulu sürüm etiketi; paketten kurulmamışsa "geliştirme". */
    public static function current(): string
    {
        return self::manifest()['version'] ?? 'geliştirme';
    }

    private static function read(string $file): ?array
    {
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : null;
    }
}
