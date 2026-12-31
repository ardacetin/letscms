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

    /** Dile göre yazılan, üst menü ve alt bilgi görünümlerinin kullandığı kısa metinler. */
    public const TEXTS = ['tagline', 'hours', 'imprint', 'signature', 'donation_text', 'newsletter_text'];

    protected $fillable = [
        'published', 'name', 'email', 'phone', 'address', 'map_url', 'texts',
        'instagram_url', 'linkedin_url', 'facebook_url', 'x_url', 'youtube_url',
    ];

    protected $casts = ['texts' => 'array'];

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

    public function textFor(string $name, string $locale): string
    {
        return trim((string) ($this->texts[$name][$locale] ?? ''));
    }

    public function phoneHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->phone);
    }
}
