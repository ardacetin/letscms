<?php

namespace App\Support;

use A17\Twill\Models\Contracts\TwillModelContract;

/** Medya kütüphanesindeki görselin <img> için gereken bilgileri. */
class Picture
{
    /**
     * @param  list<int>  $widths
     * @return array{src: string, srcset: string, width: int, height: int, alt: string, caption: string}|null
     */
    public static function for(TwillModelContract $model, string $role, array $widths = [480, 800, 1200]): ?array
    {
        $image = $model->imageAsArray($role, 'default', ['w' => max($widths)]);

        if ($image === [] || ! $image['width'] || ! $image['height']) {
            return null;
        }

        return [
            'src' => $image['src'],
            'srcset' => implode(', ', array_map(
                fn (int $width) => $model->image($role, 'default', ['w' => $width]).' '.$width.'w',
                $widths,
            )),
            'width' => (int) $image['width'],
            'height' => (int) $image['height'],
            'alt' => (string) $image['alt'],
            'caption' => (string) $image['caption'],
        ];
    }
}
