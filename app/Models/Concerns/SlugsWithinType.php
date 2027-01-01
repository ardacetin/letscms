<?php

namespace App\Models\Concerns;

/** Adres yalnızca kendi türünde tekildir: /portfolyo/ornek ile /ekip/ornek birlikte bulunabilir. */
trait SlugsWithinType
{
    public function handleSlugsOnSave(): void
    {
        $this->twillSlugData = array_map(fn (array $slug) => ['type_id' => $this->type_id] + $slug, $this->twillSlugData);
        $this->keepSlugs();
    }

    public function getSlugParams(?string $locale = null): ?array
    {
        $slugs = $this->titleSlugParams($locale);

        return match (true) {
            $slugs === null => null,
            $locale !== null => $slugs + ['type_id' => $this->type_id],
            default => array_map(fn (array $slug) => $slug + ['type_id' => $this->type_id], $slugs),
        };
    }
}
