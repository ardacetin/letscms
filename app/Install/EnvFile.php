<?php

namespace App\Install;

/** .env dosyasına yalnızca kurulumun ürettiği değerleri yazar; diğer satırlara dokunmaz. */
class EnvFile
{
    /** @param array<string, string> $values boşluk ve tırnak içermeyen değerler */
    public static function write(array $values): bool
    {
        $file = app()->environmentFilePath();

        // Önbelleğe alınmış yapılandırmada dosya okunmaz; yazmak yanıltıcı olur.
        if (app()->configurationIsCached() || ! is_file($file) || ! is_writable($file)) {
            return false;
        }

        $content = (string) file_get_contents($file);

        foreach ($values as $key => $value) {
            if (preg_match('/[\s"\'$#\\\\]/', $value)) {
                return false;
            }

            $line = "$key=$value";
            $content = preg_match("/^$key=.*$/m", $content)
                ? preg_replace("/^$key=.*$/m", $line, $content, 1)
                : rtrim($content)."\n$line\n";
        }

        return file_put_contents($file, $content, LOCK_EX) === strlen($content);
    }
}
