<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Enums\PanelArea;
use App\Http\Controllers\Twill\Concerns\WorksInPanel;

class RedirectController extends ModuleController
{
    use WorksInPanel;

    protected function panelArea(): PanelArea
    {
        return PanelArea::Seo;
    }

    protected $moduleName = 'redirects';

    protected $modelTitle = 'Yönlendirme';

    protected function setUpController(): void
    {
        $this->setTitleColumnKey('from_path');
        $this->setTitleColumnLabel(__('Eski adres'));
        $this->setTitleFormLabel(__('Eski adres (ör. /eski-sayfa)'));
        $this->setSearchColumns(['from_path', 'to_path']);
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return parent::getForm($model)->add($this->targetField());
    }

    public function getCreateForm(): Form
    {
        return Form::make()->add($this->sourceField())->add($this->targetField());
    }

    private function sourceField(): Input
    {
        return Input::make()
            ->name('from_path')
            ->label(__('Eski adres'))
            ->placeholder('/eski-sayfa')
            ->note(__('Artık kullanılmayan adres, alan adı olmadan.'))
            ->required();
    }

    private function targetField(): Input
    {
        return Input::make()
            ->name('to_path')
            ->label(__('Yeni adres'))
            ->placeholder('/yeni-sayfa')
            ->note(__('Site içi bir adres yazın. Ziyaretçi tek adımda (301) yeni adrese gider.'))
            ->required();
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()->add(
            Text::make()->field('to_path')->title(__('Yeni adres')),
        );
    }
}
