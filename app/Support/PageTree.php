<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Collection;

/** Sayfaların alt alta dizilişi: hangi sayfa hangisinin altına konabilir? */
class PageTree
{
    /** Kurumsal > Ekibimiz > Danışma kurulu. Daha derini hem adresi hem menüyü okunmaz kılar. */
    public const LEVELS = 3;

    /** @return array<int, string> sayfa numarası => "Kurumsal / Ekibimiz" */
    public function parentChoices(?int $pageId): array
    {
        $pages = Page::query()->with('translations')->orderBy('id')->get()->keyBy('id');
        $below = $pageId === null ? 0 : $this->height($pageId, $pages->groupBy('parent_id'));

        return $pages
            ->map(fn (Page $page) => $this->line($page, $pages))
            ->filter(fn (array $line) => ! in_array($pageId, array_column($line, 'id'), true)
                && end($line)->templateEnum()->allowsHierarchy()
                && count($line) + 1 + $below <= self::LEVELS)
            ->map(fn (array $line) => implode(' / ', array_map(fn (Page $page) => (string) $page->title, $line)))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->all();
    }

    /** En üst sayfadan verilen sayfaya. @return list<Page> */
    private function line(Page $page, Collection $pages): array
    {
        $line = [];

        while ($page !== null && ! isset($line[$page->id])) {
            $line = [$page->id => $page] + $line;
            $page = $pages->get($page->parent_id);
        }

        return array_values($line);
    }

    /** Sayfanın altında kaç düzey var? */
    private function height(int $id, Collection $children, int $guard = self::LEVELS): int
    {
        $below = $guard === 0 ? collect() : $children->get($id, collect());

        return $below->isEmpty() ? 0 : 1 + $below->max(fn (Page $child) => $this->height($child->id, $children, $guard - 1));
    }
}
