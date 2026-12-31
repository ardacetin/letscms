<?php

namespace App\Tools;

/** Bir sayfanın araçları ve yalnızca onların ihtiyaç duyduğu dosyalar. */
final readonly class ToolSet
{
    /** @param list<array<string, mixed>> $buttons */
    public function __construct(
        public ?array $announcement = null,
        public array $buttons = [],
        public ?array $consent = null,
    ) {}

    public function button(string $key): ?array
    {
        return collect($this->buttons)->firstWhere('key', $key);
    }

    /** @return array<string, list<array>> konum => köşeye yakından uzağa düğmeler */
    public function stacks(): array
    {
        return collect($this->buttons)->sortBy('priority')->groupBy('position')->map->values()->map->all()->all();
    }

    /** @return list<string> */
    public function entries(): array
    {
        return array_keys(array_filter([
            'resources/css/tools/announcement.css' => $this->announcement !== null,
            'resources/js/tools/announcement.js' => $this->announcement['dismissible'] ?? false,
            'resources/css/tools/dock.css' => $this->buttons !== [],
            'resources/js/tools/dock.js' => $this->buttons !== [],
            'resources/css/tools/accessibility.css' => $this->button('erisilebilirlik') !== null,
            'resources/js/tools/accessibility.js' => $this->button('erisilebilirlik') !== null,
            'resources/css/tools/consent.css' => $this->consent !== null,
            'resources/js/tools/consent.js' => $this->consent !== null,
        ]));
    }
}
