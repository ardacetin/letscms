<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Menu;
use App\Models\Page;
use App\Support\MenuBuilder;
use Illuminate\Support\Arr;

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
        // Son bağlantı da silindiğinde panel "repeaters" alanını göndermez.
        $fields['repeaters']['items'] ??= [];

        return parent::prepareFieldsBeforeSave($object, $fields);
    }

    /** Seçili sayfanın panelde görünen adı kayıtla birlikte eskimesin. */
    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);
        $pages = Page::query()->with('translations')
            ->findMany(collect($object->items)->map(MenuBuilder::pageId(...))->filter())
            ->keyBy('id');

        foreach ($fields['repeaterBrowsers']['items'] ?? [] as $key => $selected) {
            $fields['repeaterBrowsers']['items'][$key] = array_values(array_filter(array_map(
                fn (array $item) => ($page = $pages->get($item['id'] ?? null))
                    ? ['name' => (string) $page->title] + $item
                    : null,
                Arr::wrap($selected),
            )));
        }

        return $fields;
    }
}
