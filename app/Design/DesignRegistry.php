<?php

namespace App\Design;

/**
 * config/designs.php içindeki tek kayıt listesini okur. Katalog, panel ve ön yüz
 * aynı listeyi kullanır; görünüm yolu her zaman buradan gelir, girdiden üretilmez.
 */
class DesignRegistry
{
    /** @return array<string, array<string, mixed>> kimlik => tanım */
    public function all(): array
    {
        return array_map(fn (array $design) => array_replace($design, array_map(__(...), array_intersect_key(
            $design, ['name' => 1, 'description' => 1, 'empty' => 1, 'content' => 1],
        ))), config('designs.items'));
    }

    /** @return array<string, array<string, mixed>> */
    public function family(Family $family): array
    {
        return array_filter($this->all(), fn (array $design) => $design['family'] === $family->value);
    }

    public function find(Family $family, ?string $id): ?array
    {
        return $this->family($family)[$id ?? ''] ?? null;
    }

    /** Ailenin her zaman çalışan varsayılanı. */
    public function safeDefault(Family $family): string
    {
        return config('designs.defaults.'.$family->value);
    }

    /** @return list<string> verilen alanı kullanan görünümler */
    public function using(Family $family, string $field): array
    {
        return array_keys(array_filter(
            $this->family($family),
            fn (array $design) => in_array($field, $design['fields'], true),
        ));
    }
}
