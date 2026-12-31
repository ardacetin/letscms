<?php

namespace App\Models\Concerns;

use App\Support\Picture;

/** Kapak ve paylaşım görseli tanımları ile ortak görsel yardımcıları. */
trait HasSeo
{
    public $mediasParams = [
        'cover' => [
            'default' => [['name' => 'default', 'ratio' => 16 / 9]],
        ],
        'share' => [
            'default' => [['name' => 'default', 'ratio' => 1200 / 630]],
        ],
    ];

    public function picture(string $role, array $widths): ?array
    {
        return Picture::for($this, $role, $widths);
    }

    public function shareImageUrl(): ?string
    {
        return $this->socialImage('share', 'default', [], true)
            ?? $this->socialImage('cover', 'default', [], true);
    }
}
