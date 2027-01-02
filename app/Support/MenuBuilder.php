<?php

namespace App\Support;

use A17\Twill\Models\File;
use App\Entries\Types;
use App\Models\Page;
use App\Settings\Sections\Menus;
use App\Settings\Settings;
use Illuminate\Support\Collection;

/** Paneldeki menüleri geçerli dilde gösterilebilecek bağlantılara çevirir. */
class MenuBuilder
{
    public function __construct(private readonly SiteUrls $urls, private readonly Settings $settings) {}

    /**
     * Adresi olmayan satır yalnızca altındakileri açan başlıktır.
     *
     * @return list<array{label: string, url: ?string, external: bool, active: bool, open: bool, description: string, children: list<array>}>
     */
    public function items(string $key): array
    {
        $locale = app()->getLocale();
        $items = collect($this->settings->get('menuler.'.$key) ?? []);
        $current = '/'.trim(request()->path(), '/');

        $pages = Page::query()
            ->published()
            ->withActiveTranslations($locale)
            ->with(Page::ADDRESS)
            ->findMany($items->map(fn ($item) => self::pageId($item))->filter(fn (mixed $id) => is_int($id))->unique())
            ->keyBy('id');

        $files = File::query()->findMany($items->pluck('file')->filter()->unique())->keyBy('id');
        $nodes = $path = [];

        foreach ($items as $item) {
            $level = Menus::level($item);
            $path = array_filter($path, fn (int $above) => $above < $level, ARRAY_FILTER_USE_KEY);
            $link = $this->link($item, $pages, $files, $locale, $current);

            // Gizlenen satırın altındakiler komşu başlığa kaymaz; bir üst kademeye, yoksa menünün kendisine bağlanır.
            if ($link !== null) {
                $shown = array_filter($path, is_int(...));
                $nodes[] = ['parent' => $shown === [] ? null : end($shown)] + $link;
            }

            $path[$level] = $link === null ? null : array_key_last($nodes);
        }

        return $this->tree($nodes, null);
    }

    private function tree(array $nodes, ?int $parent): array
    {
        $branch = [];

        foreach (array_filter($nodes, fn (array $node) => $node['parent'] === $parent) as $index => $node) {
            $children = $this->tree($nodes, $index);

            // Altında bu dilde bağlantı kalmayan başlık gösterilmez.
            if ($node['url'] !== null || $children !== []) {
                unset($node['parent']);
                $branch[] = ['children' => $children, 'open' => $node['active'] || in_array(true, array_column($children, 'open'), true)] + $node;
            }
        }

        return $branch;
    }

    private function link(array $item, Collection $pages, Collection $files, string $locale, string $current): ?array
    {
        $label = trim((string) ($item['label'][$locale] ?? ''));
        $rest = ['description' => trim((string) ($item['description'][$locale] ?? ''))];

        if ($pageId = self::pageId($item)) {
            // Yayında olmayan sayfa veya çeviri menüde yer almaz.
            $type = is_string($pageId) ? app(Types::class)->find((int) substr($pageId, 1)) : null;
            $page = $type === null ? $pages->get($pageId) : null;
            $url = match (true) {
                $type !== null => $this->urls->type($type, $locale),
                $page !== null => $this->urls->page($page, $locale),
                default => null,
            };

            return $url === null ? null : [
                'label' => $label ?: ($type?->listTitle() ?? (string) $page->title),
                'url' => $url,
                'external' => false,
                'active' => $url === $current || ($url !== '/' && str_starts_with($current, $url.'/')
                    && ! in_array($url, ['/'.$locale], true)),
                ...$rest,
            ];
        }

        if (blank($item['file'] ?? null) && blank($item['url'] ?? null)) {
            // Başlık bu dile çevrilmemişse altındakiler başıboş kalmasın; yazıldığı dildeki adıyla durur.
            $label = $label ?: trim((string) ($item['label'][config('site.default_locale')] ?? '')) ?: trim((string) array_first(array_filter((array) ($item['label'] ?? []))));

            return $label === '' ? null : ['label' => $label, 'url' => null, 'external' => false, 'active' => false, ...$rest];
        }

        // Silinen belgenin yerine dış adres geçmez; bağlantı kalkar.
        $url = filled($item['file'] ?? null)
            ? (($file = $files->get((int) $item['file'])) ? Document::url($file) : null)
            : ExternalUrl::clean($item['url'] ?? null);

        return $url === null || $label === '' ? null : [
            'label' => $label, 'url' => $url, 'external' => true, 'active' => false, ...$rest,
        ];
    }

    /** Sayfanın numarası veya içerik türünün "t5" biçimindeki karşılığı. */
    private static function pageId(array $item): int|string|null
    {
        $id = $item['page'] ?? null;

        return match (true) {
            blank($id) => null,
            str_starts_with((string) $id, Menus::TYPE) => (string) $id,
            default => (int) $id,
        };
    }
}
