<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Enums\PanelArea;
use App\Http\Controllers\Twill\Concerns\WorksInPanel;
use App\Http\Controllers\Twill\Concerns\WorksWithinType;
use App\Models\Entry;
use App\Models\Term;

/** İçerik türünün kategorileri. */
class TermController extends ModuleController
{
    use WorksInPanel, WorksWithinType {
        WorksInPanel::callAction as private callInPanel;
    }

    /** @var array<int, int>|null */
    private ?array $counts = null;

    protected $moduleName = 'terms';

    protected $modelTitle = 'Kategori';

    protected $defaultOrders = ['position' => 'asc'];

    protected function panelArea(): PanelArea
    {
        return PanelArea::Content;
    }

    protected function setUpController(): void
    {
        $this->setTitleColumnLabel('Kategori adı');
        $this->setTitleFormLabel('Kategori adı');
        $this->setSearchColumns(['title']);
        $this->disablePermalink();
        $this->disablePublish();
        $this->enableEditInModal();
        $this->enableReorder();
        $this->eagerLoadListingRelations(['translations']);
    }

    public function callAction($method, $parameters)
    {
        $this->openType();
        $this->titleFormLabel = __($this->titleFormLabel);

        return $this->callInPanel($method, $parameters);
    }

    /** Kategori listedeki pencerede düzenlenir; ayrı sayfası yoktur. */
    public function edit(TwillModelContract|int $id): mixed
    {
        return request()->ajax() ? parent::edit($id) : to_route('twill.terms.index', ['tur' => $this->type->id]);
    }

    public function additionalTableActions(): array
    {
        return [['name' => __(':type listesine dön', ['type' => $this->type->title]), 'link' => route('twill.entries.index', ['tur' => $this->type->id]), 'size' => 'small', 'variant' => 'secondary', 'type' => 'a']];
    }

    /** @return array<int, int> kategori => kayıt; liste bütün satırlar için tek sorgu yapar */
    private function counts(): array
    {
        return $this->counts ??= array_count_values(Entry::query()->where('type_id', $this->type->id)->pluck('terms')->flatten()->filter()->map(intval(...))->all());
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()->add(Text::make()->field('type_id')->title(__('Kayıt sayısı'))
            ->customRender(fn (Term $term) => (string) ($this->counts()[$term->id] ?? 0)));
    }
}
