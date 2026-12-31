<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\Page;

/** Menü kayıtlarını geçerli dilde gösterilebilecek bağlantılara çevirir. */
class MenuBuilder
{
    public function __construct(private readonly SiteUrls $urls) {}

    /** @return list<array{label: string, url: string, external: bool, active: bool}> */
    public function items(string $key): array
    {
        $locale = app()->getLocale();
        $items = collect(Menu::query()->where('key', $key)->value('items') ?? []);
        $current = '/'.trim(request()->path(), '/');

        $pages = Page::query()
            ->published()
            ->withActiveTranslations($locale)
            ->with('slugs')
            ->findMany($items->map(fn ($item) => self::pageId($item))->filter()->unique())
            ->keyBy('id');

        return $items->map(function (array $item) use ($pages, $locale, $current) {
            $label = trim((string) ($item['label'][$locale] ?? ''));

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
                ];
            }

            $url = ExternalUrl::clean($item['url'] ?? null);

            return $url === null || $label === '' ? null : [
                'label' => $label, 'url' => $url, 'external' => true, 'active' => false,
            ];
        })->filter()->values()->all();
    }

    public static function pageId(array $item): ?int
    {
        $id = $item['browsers']['page'][0]['id'] ?? null;

        return $id === null ? null : (int) $id;
    }
}
