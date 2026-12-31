<?php

namespace App\Support;

/** Editörün yazdığı dış bağlantının güvenli olup olmadığı. */
class ExternalUrl
{
    public static function clean(?string $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('#^(https?://[^\s/]+|mailto:[^\s]+|tel:[+0-9][0-9 ()-]*$)#i', $url) ? $url : null;
    }
}
