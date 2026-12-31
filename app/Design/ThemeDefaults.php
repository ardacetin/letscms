<?php

namespace App\Design;

use App\Site\Site;

/**
 * Sitenin panelden değiştirilmemiş tema değerleri: ortak app.css ve onu ezen
 * theme.css dosyalarının @theme bölümleri. Panel başlangıçta bunları gösterir.
 */
class ThemeDefaults
{
    /** @var array<string, string>|null */
    private ?array $values = null;

    public function __construct(private readonly Site $site) {}

    public function get(string $name): ?string
    {
        return $this->values()[$name] ?? null;
    }

    /** #rrggbb; renk değilse (ör. currentColor) null. */
    public function color(string $name): ?string
    {
        $value = strtolower((string) $this->get($name));

        return match (1) {
            preg_match('/^#[0-9a-f]{6}$/', $value) => $value,
            preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $hex) => "#$hex[1]$hex[1]$hex[2]$hex[2]$hex[3]$hex[3]",
            default => null,
        };
    }

    private function values(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $this->values = [];

        foreach ([resource_path('css/app.css'), $this->site->path('theme.css')] as $file) {
            $css = is_file($file) ? preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($file)) : '';
            preg_match_all('/@theme\s*\{(.*?)\n\}/s', $css, $blocks);
            preg_match_all('/--([a-z0-9-]+):\s*([^;]+);/', implode("\n", $blocks[1]), $pairs, PREG_SET_ORDER);

            foreach ($pairs as [, $name, $value]) {
                $this->values[$name] = trim($value);
            }
        }

        return $this->values;
    }
}
