<?php

namespace App\WordPress;

/** Eski adreslerin karşılaştırılabilir özetleri: http, www, CDN ve sondaki "/" farkı eşleşmeyi bozmaz. */
class Address
{
    public static function file(string $url): string
    {
        $path = rawurldecode((string) preg_replace('/[?#].*$/s', '', trim($url)));
        $upload = preg_match('#/uploads/(.+)$#i', $path, $match) === 1;

        return sha1('dosya:'.($upload ? $match[1] : preg_replace('#^(https?:)?//(www\.)?#i', '', $path)));
    }

    public static function content(string $url): ?string
    {
        $path = trim(mb_strtolower(rawurldecode((string) parse_url($url, PHP_URL_PATH))), '/');

        return $path === '' ? null : sha1('icerik:'.$path);
    }

    /** Adresin dil bölümü: "/en", Polylang'in uzun biçiminde "/language/en". Dil adreste yoksa boştur. */
    public static function language(string $url, string $site, ?string $locale): string
    {
        $path = '/'.ltrim(substr((string) parse_url($url, PHP_URL_PATH), strlen(rtrim((string) parse_url($site, PHP_URL_PATH), '/'))), '/');

        return preg_match('#^(/(?:language/)?('.($locale === null ? '[a-z]{2}' : preg_quote($locale, '#')).'))(/|$)#', $path, $match) === 1 ? $match[1] : '';
    }

    public static function form(string $hash): string
    {
        return sha1('form:'.substr($hash, 0, 7));
    }

    /**
     * WordPress'in ürettiği küçük boyların aslı: foto-300x200.jpg => foto.jpg, foto-scaled.jpg.
     *
     * @return list<string> denenecek özetler, en yakını önce
     */
    public static function variants(string $url): array
    {
        $url = (string) preg_replace('/[?#].*$/s', '', $url);
        $base = preg_replace('/-\d+x\d+(?=\.\w+$)/', '', $url);

        return array_values(array_unique(array_map(self::file(...), [
            $url, $base,
            preg_replace('/(?<!-scaled)(\.\w+)$/', '-scaled$1', $base),
            preg_replace('/-scaled(?=\.\w+$)/', '', $base),
            preg_replace('/-e\d{10,}(?=\.\w+$)/', '', $base),
        ])));
    }
}
