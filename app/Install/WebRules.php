<?php

namespace App\Install;

/**
 * Web kökündeki .htaccess dosyasını hosting paneliyle paylaşır. cPanel; PHP sürümünü, PHP ayarlarını ve
 * yönlendirmeleri aynı dosyaya yazar. Uygulama yalnızca kendi işaretli bölümünü yeniler, gerisine dokunmaz.
 */
class WebRules
{
    private const string BLOCK = '/^# BEGIN Uygulama\b.*?^# END Uygulama\b[^\n]*/ms';

    /** v1.0.11 ve öncesinin işaretsiz kuralları. */
    private const string OLD = '/^<IfModule mod_rewrite\.c>\s*<IfModule mod_negotiation\.c>.*?AddOutputFilterByType DEFLATE[^\n]*\n<\/IfModule>/ms';

    public static function merge(string $current, string $rules): string
    {
        $current = str_replace("\r\n", "\n", $current);
        $rules = trim($rules);

        foreach ([self::BLOCK, self::OLD] as $pattern) {
            if (preg_match($pattern, $current)) {
                return rtrim((string) preg_replace_callback($pattern, fn () => $rules, $current, 1))."\n";
            }
        }

        return ltrim(rtrim($current)."\n\n").$rules."\n";
    }

    /** Dosya yöneticisiyle yüklenen kurulumda kuralları web köküne yazar. SSH kurulumunda bunu "site" betiği yapar. */
    public static function sync(): bool
    {
        $rules = resource_path('htaccess.conf');

        return ! is_file($rules) || self::write(public_path('.htaccess'), (string) file_get_contents($rules));
    }

    /** Yarım yazılmış .htaccess bütün siteyi durdurur; dosya hazırlanıp tek adımda yerine konur. */
    public static function write(string $file, string $rules, ?string $from = null): bool
    {
        $current = is_file($file) ? (string) file_get_contents($file) : '';
        $merged = self::merge($from ?? $current, $rules);

        if ($merged === $current) {
            return true;
        }

        $temporary = $file.'.'.bin2hex(random_bytes(4));

        if (@file_put_contents($temporary, $merged) !== strlen($merged) || ! @chmod($temporary, 0644) || ! @rename($temporary, $file)) {
            @unlink($temporary);

            return false;
        }

        return true;
    }
}
