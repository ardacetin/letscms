<?php

namespace App\Support;

/** YouTube adresinden video kimliği. Adresin kendisi sayfaya basılmaz. */
class VideoUrl
{
    public static function id(mixed $url): ?string
    {
        $pattern = '#^https://(?:(?:www\.|m\.)?youtube\.com/(?:watch\?(?:[^\s]*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&\#/]|$)#';

        return is_string($url) && preg_match($pattern, trim($url), $match) ? $match[1] : null;
    }
}
