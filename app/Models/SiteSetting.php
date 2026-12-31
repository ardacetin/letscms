<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Model;

/** Tek kayıtlık site ayarları. */
class SiteSetting extends Model
{
    use HasMedias;

    public const NETWORKS = [
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'facebook' => 'Facebook',
        'x' => 'X',
        'youtube' => 'YouTube',
    ];

    protected $fillable = [
        'published', 'name', 'email', 'phone', 'address',
        'instagram_url', 'linkedin_url', 'facebook_url', 'x_url', 'youtube_url',
    ];

    public $mediasParams = [
        'logo' => [
            'default' => [['name' => 'free', 'ratio' => 0]],
        ],
        'favicon' => [
            'default' => [['name' => 'default', 'ratio' => 1]],
        ],
        'share' => [
            'default' => [['name' => 'default', 'ratio' => 1200 / 630]],
        ],
    ];

    public static function current(): self
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, static::query()->with('medias')->first()
                ?? new static(['name' => config('app.name')]));
        }

        return $attributes->get(self::class);
    }

    /** @return array<string, string> ağ adı => adres */
    public function socialLinks(): array
    {
        $links = [];

        foreach (self::NETWORKS as $key => $label) {
            if (filled($this->{$key.'_url'})) {
                $links[$label] = $this->{$key.'_url'};
            }
        }

        return $links;
    }

    public function phoneHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->phone);
    }
}
