<?php

namespace App\Panel;

use A17\Twill\View\Components\Navigation\NavigationLink;

/** Ayar bölümünün yayın ve sürüm ekranlarında da seçili kalan menü bağlantısı. */
class PanelLink extends NavigationLink
{
    private ?string $prefix = null;

    public static function to(string $title, string $route, array $arguments = [], ?string $prefix = null): self
    {
        $link = new self;
        $link->title($title)->forRoute('twill.'.$route, $arguments);
        $link->prefix = $prefix === null ? null : 'twill.'.$prefix;

        return $link;
    }

    public function isActive(): bool
    {
        $route = request()->route();

        return parent::isActive() || ($this->prefix !== null && str_starts_with((string) $route?->getName(), $this->prefix)
            && array_intersect_assoc($this->getRouteArguments(), array_filter($route->parameters(), is_scalar(...))) === $this->getRouteArguments());
    }
}
