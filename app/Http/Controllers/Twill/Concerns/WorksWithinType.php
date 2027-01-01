<?php

namespace App\Http\Controllers\Twill\Concerns;

use A17\Twill\Services\Listings\Filters\QuickFilters;
use App\Entries\Types;
use App\Models\Type;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Kayıt ve kategori ekranları bütün içerik türlerinde ortaktır. Liste hangi türün açık olduğunu
 * adresteki "tur" değerinden, kayıt ekranı kaydın kendisinden öğrenir.
 */
trait WorksWithinType
{
    /** Twill formu denetleyici kurulurken de ister; o sırada tür henüz belli değildir. */
    protected ?Type $type = null;

    /** Tür, ekranın adları ve alanları kurulmadan önce bilinmelidir. */
    protected function openType(): void
    {
        $types = app(Types::class);
        $record = request()->route(Str::singular($this->moduleName)) ?? request()->route('id') ?? request()->input('id');
        $model = $this->repository->getBaseModel();
        $id = $record === null ? request()->query('tur')
            : ($record instanceof Model ? $record->type_id : $model->newQuery()->withTrashed()->whereKey((int) $record)->value('type_id'));

        $this->type = ($id === null ? $types->all()->first() : $types->find((int) $id)) ?? abort(404);
        // Menüde açık olan türün bağlantısı seçili görünür.
        request()->attributes->set('icerik-turu', $this->type->id);
    }

    protected function getIndexItems(array $scopes = [], bool $forcePagination = false)
    {
        return parent::getIndexItems(['type_id' => $this->type->id] + $scopes, $forcePagination);
    }

    /** Liste, yeni kayıt ve sayaçlar açık olan türde kalır. */
    protected function indexData($request): array
    {
        $open = fn (string $action) => moduleRoute($this->moduleName, $this->routePrefix, $action, ['tur' => $this->type->id]);

        return ['indexUrl' => $open('index'), 'storeUrl' => $open('store')];
    }

    public function store($parentModuleId = null)
    {
        request()->merge(['type_id' => $this->type->id]);

        return parent::store($parentModuleId);
    }

    protected function getBackLinkSessionKey()
    {
        return $this->moduleName.$this->type->id.'_back_link';
    }

    protected function setBackLink($back_link = null, $params = [])
    {
        parent::setBackLink($back_link ?? moduleRoute($this->moduleName, $this->routePrefix, 'index', ['tur' => $this->type->id]), $params);
    }

    /** Twill sayaçları yalnızca üst kaydı olan modüllerde süzer. */
    protected function getDefaultQuickFilters(): QuickFilters
    {
        $filters = parent::getDefaultQuickFilters();

        foreach ($filters as $filter) {
            $slug = $filter->getQueryString();
            $filter->amount(fn () => $this->repository->getCountByStatusSlug($slug, ['type_id' => $this->type->id]));
        }

        return $filters;
    }
}
