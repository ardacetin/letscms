<?php

namespace App\Support;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Models\Media;

/** Medya kütüphanesindeki görselin <img> için gereken bilgileri. */
class Picture
{
    /**
     * @param  list<int>  $widths
     * @return array{src: string, srcset: string, width: int, height: int, alt: string, caption: string}|null
     */
    public static function for(TwillModelContract $model, string $role, array $widths = [480, 800, 1200], string $crop = 'default'): ?array
    {
        $media = $model->imageObjects($role, $crop)->first();

        return $media === null ? null : self::fromMedia($model, $media, $role, $crop, $widths);
    }

    /**
     * @param  list<int>  $widths
     * @return list<array<string, mixed>>
     */
    public static function all(TwillModelContract $model, string $role, array $widths = [480, 800, 1200]): array
    {
        return $model->imageObjects($role)->map(fn (Media $media) => self::fromMedia($model, $media, $role, 'default', $widths))
            ->filter()->values()->all();
    }

    /** Sosyal ağlar SVG önizlemesi göstermez; sıradaki görsele geçilsin diye null döner. */
    public static function forSharing(TwillModelContract $model, string $role): ?string
    {
        $url = $model->socialImage($role, 'default', [], true);

        return $url === null || str_ends_with(strtolower($url), '.svg') ? null : $url;
    }

    private static function fromMedia(TwillModelContract $model, Media $media, string $role, string $crop, array $widths): ?array
    {
        $image = $model->imageAsArray($role, $crop, ['w' => max($widths)], $media);

        if ($image === [] || ! $image['width'] || ! $image['height']) {
            return null;
        }

        return [
            'src' => $image['src'],
            'srcset' => implode(', ', array_map(
                fn (int $width) => $model->image($role, $crop, ['w' => $width], false, false, $media).' '.$width.'w',
                $widths,
            )),
            'width' => (int) $image['width'],
            'height' => (int) $image['height'],
            'alt' => (string) $image['alt'],
            'caption' => (string) $image['caption'],
        ];
    }
}
