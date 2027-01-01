<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\BlockEditor;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Entries\EntryForm;
use App\Entries\EntryView;
use App\Entries\Types;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Http\Controllers\Twill\Concerns\EditsContent;
use App\Http\Controllers\Twill\Concerns\WorksWithinType;
use App\Models\Entry;
use App\Support\SiteTime;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/** Panelden tanımlanan içerik türlerinin kayıtları. */
class EntryController extends ModuleController
{
    use EditsContent, WorksWithinType {
        EditsContent::callAction as private callInPanel;
    }

    protected $moduleName = 'entries';

    protected $defaultOrders = ['publish_start_date' => 'desc'];

    protected function setUpController(): void
    {
        $this->setUpContent('Kayıt', 'Ad veya başlık');
    }

    public function callAction($method, $parameters)
    {
        $this->openType();
        $this->modelTitle = $this->type->entryName();

        if ($this->type->option('sort') === 'elle') {
            $this->enableReorder();
            $this->defaultOrders = ['position' => 'asc'];
        }

        if (! $this->type->option('detail')) {
            $this->disablePermalink();
        }

        return $this->callInPanel($method, $parameters);
    }

    protected function getLocalizedPermalinkBase(): array
    {
        return collect(getLocales())->mapWithKeys(fn (string $locale) => [$locale => $this->type->baseIn($locale)])->all();
    }

    public function getForm(TwillModelContract $model): Form
    {
        if ($this->type === null) {
            return parent::getForm($model);
        }

        $form = $this->contentForm(parent::getForm($model), [
            Input::make()->name('summary')->label(__('Özet'))->type('textarea')->rows(3)->maxLength(300)
                ->note(__('Listede ve arama sonuçlarında görünür.'))->translatable(),
            ...app(EntryForm::class)->fields($this->type, $model instanceof Entry ? (array) $model->data : []),
        ], __('Listede ve kaydın başında görünür.'));

        return $this->type->option('builder') ? $form : $form->filter(fn (mixed $field) => ! $field instanceof BlockEditor);
    }

    protected function formData($request): array
    {
        // Sayfa oluşturucu kapalıysa düzenleyici düğmesi de görünmez.
        return $this->type->option('builder') ? [] : ['editor' => false];
    }

    /** Gönderilmeyen alan önizlemede de boş sayılsın diye tam kayıt gibi işlenir. */
    public function preview(int $id): View
    {
        request()->merge(['cmsSaveType' => 'onizleme']);

        return parent::preview($id);
    }

    public function additionalTableActions(): array
    {
        $user = Auth::guard('twill_users')->user();
        $may = fn (PanelArea $area) => $user?->can('panel', [$area, PanelAction::Edit]) ?? false;

        return array_values(array_filter([
            $this->type->option('categories') ? ['name' => __('Kategoriler'), 'link' => route('twill.terms.index', ['tur' => $this->type->id]), 'size' => 'small', 'variant' => 'secondary', 'type' => 'a'] : null,
            $may(PanelArea::General) ? ['name' => __('Alanlar ve görünüm'), 'link' => route('twill.types.edit', $this->type->id), 'size' => 'small', 'variant' => 'secondary', 'type' => 'a'] : null,
        ]));
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        $columns = parent::additionalIndexTableColumns();

        foreach ($this->type->definition()->fields as $field) {
            if ($field->is('card') && $field->type->fitsOnCard()) {
                $columns->add(Text::make()->field($field->name)->title($field->label())
                    ->customRender(fn (Entry $entry) => e(EntryView::of($entry)->plain($field))));
            }
        }

        if ($this->type->option('categories') && app(Types::class)->terms($this->type->id)->isNotEmpty()) {
            $columns->add(Text::make()->field('terms')->title(__('Kategoriler'))
                ->customRender(fn (Entry $entry) => e($entry->categories()->map->name()->implode(', '))));
        }

        return $columns->add(Text::make()->field('publish_start_date')->title(__('Yayın tarihi'))->sortable()
            ->customRender(fn (Entry $entry) => SiteTime::local($entry->publish_start_date)?->format('d.m.Y H:i') ?? ''));
    }
}
