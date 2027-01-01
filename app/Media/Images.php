<?php

namespace App\Media;

use A17\Twill\Services\MediaLibrary\Glide;

/**
 * Görsel adresi uzantıyla bitmez: /img/foto.jpg/gorsel?w=800&s=…
 *
 * Bazı hostinglerin CDN'i ve nginx'i ".jpg" ve ".png" ile biten adresi durağan dosya sayar,
 * sorgu kısmını siler. Boyut ve imza orada olduğundan görsel 404 verir. Sonekin
 * bulunmadığı eski adresler de açılmaya devam eder.
 */
class Images extends Glide
{
    private const string SUFFIX = '/gorsel';

    public function render($path)
    {
        return parent::render(preg_replace('~'.self::SUFFIX.'$~', '', $path));
    }

    public function getUrl($id, array $params = [])
    {
        return $this->withSuffix(parent::getUrl($id, $params));
    }

    public function getRawUrl($id)
    {
        return $this->withSuffix(parent::getRawUrl($id));
    }

    private function withSuffix(string $url): string
    {
        return preg_replace('~(?<!'.self::SUFFIX.')\?~', self::SUFFIX.'?', $url, 1);
    }
}
