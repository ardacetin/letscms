<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Menu;
use App\Models\Page;
use App\Support\MenuBuilder;

class MenuRepository extends ModuleRepository
{
    use HandleJsonRepeaters;

    protected $jsonRepeaters = ['items'];

    public function __construct(Menu $model)
    {
        $this->model = $model;
    }

    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        // Son bağlantı da silindiğinde panel "items" anahtarını göndermez. Sayfanın
        // yalnızca kimliği saklanır; adı ve adresi her zaman kaydından okunur.
        $fields['repeaters']['items'] = array_map(fn (array $item) => [
            'id' => $item['id'] ?? null,
            'label' => $item['label'] ?? [],
            'url' => $item['url'] ?? null,
            'child' => (bool) ($item['child'] ?? false),
            'description' => $item['description'] ?? [],
            'browsers' => ($pageId = MenuBuilder::pageId($item)) === null
                ? []
                : ['page' => [['id' => $pageId, 'endpointType' => 'pages']]],
        ], array_values($fields['repeaters']['items'] ?? []));

        return parent::prepareFieldsBeforeSave($object, $fields);
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);
        $items = $object->items ?? [];
        $pages = Page::query()->with('translations')
            ->findMany(collect($items)->map(MenuBuilder::pageId(...))->filter())
            ->keyBy('id');

        foreach ($items as $index => $item) {
            $page = $pages->get(MenuBuilder::pageId($item));
            $browser = 'blocks['.($item['id'] ?? $index).'][page]';

            $fields['repeaterBrowsers']['items'][$browser] = $page ? [[
                'id' => $page->id,
                'name' => (string) $page->title,
                'edit' => moduleRoute('pages', '', 'edit', $page->id),
                'endpointType' => 'pages',
            ]] : [];

            // Kapalı satırda menü metni, yoksa seçili sayfanın başlığı görünür.
            if ($page && blank($item['label'][config('site.default_locale')] ?? null)) {
                $fields['repeaters']['items'][$index]['title'] = (string) $page->title;
            } else {
                $fields['repeaters']['items'][$index]['hideTitlePrefix'] = true;
            }
        }

        return $fields;
    }
}
