<?php

namespace App\Support;

use A17\Twill\Models\File;
use App\Models\Page;
use App\Settings\Settings;
use Illuminate\Support\Collection;

/** Paneldeki menüleri geçerli dilde gösterilebilecek bağlantılara çevirir. */
class MenuBuilder
{
    public function __construct(private readonly SiteUrls $urls, private readonly Settings $settings) {}

    /** @return list<array{label: string, url: string, external: bool, active: bool, description: string, children: list<array>}> */
    public function items(string $key): array
    {
        $locale = app()->getLocale();
        $items = collect($this->settings->get('menuler.'.$key) ?? []);
        $current = '/'.trim(request()->path(), '/');

        $pages = Page::query()
            ->published()
            ->withActiveTranslations($locale)
            ->with(Page::ADDRESS)
            ->findMany($items->map(fn ($item) => self::pageId($item))->filter()->unique())
            ->keyBy('id');

        $files = File::query()->findMany($items->pluck('file')->filter()->unique())->keyBy('id');
        $menu = [];
        $parent = null;

        foreach ($items as $item) {
            $link = $this->link($item, $pages, $files, $locale, $current);
            $isChild = (bool) ($item['child'] ?? false);

            if ($link === null) {
                // Gizlenen başlığın alt bağlantıları bir önceki başlığa kaymaz, kendi başına durur.
                $parent = $isChild ? $parent : null;
            } elseif ($isChild && $parent !== null) {
                $menu[$parent]['children'][] = $link;
            } else {
                $menu[] = $link;
                $parent = $isChild ? null : array_key_last($menu);
            }
        }

        return $menu;
    }

    private function link(array $item, Collection $pages, Collection $files, string $locale, string $current): ?array
    {
        $label = trim((string) ($item['label'][$locale] ?? ''));
        $rest = ['description' => trim((string) ($item['description'][$locale] ?? '')), 'children' => []];

        if ($pageId = self::pageId($item)) {
            // Yayında olmayan sayfa veya çeviri menüde yer almaz.
            $page = $pages->get($pageId);
            $url = $page ? $this->urls->page($page, $locale) : null;

            return $url === null ? null : [
                'label' => $label !== '' ? $label : (string) $page->title,
                'url' => $url,
                'external' => false,
                'active' => $url === $current || ($url !== '/' && str_starts_with($current, $url.'/')
                    && ! in_array($url, ['/'.$locale], true)),
                ...$rest,
            ];
        }

        // Silinen belgenin yerine dış adres geçmez; bağlantı kalkar.
        $url = filled($item['file'] ?? null)
            ? (($file = $files->get((int) $item['file'])) ? Document::url($file) : null)
            : ExternalUrl::clean($item['url'] ?? null);

        return $url === null || $label === '' ? null : [
            'label' => $label, 'url' => $url, 'external' => true, 'active' => false, ...$rest,
        ];
    }

    private static function pageId(array $item): ?int
    {
        $id = $item['page'] ?? null;

        return blank($id) ? null : (int) $id;
    }
}
