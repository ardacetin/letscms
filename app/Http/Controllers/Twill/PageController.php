<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\PageTemplate;
use App\Http\Controllers\Twill\Concerns\EditsContent;

class PageController extends ModuleController
{
    use EditsContent;

    protected $moduleName = 'pages';

    protected function setUpController(): void
    {
        $this->setUpContent('Sayfa', 'Sayfa başlığı');
        $this->setPermalinkBase('');
    }

    public function getForm(TwillModelContract $model): Form
    {
        return $this->contentForm(parent::getForm($model), [
            Select::make()
                ->name('template')
                ->label('Sayfa düzeni')
                ->note('Ana sayfa, haber listesi ve iletişim düzenleri sitede birer kez kullanılabilir.')
                ->options(Options::make(array_map(
                    fn (PageTemplate $template) => Option::make($template->value, $template->label()),
                    PageTemplate::cases(),
                )))
                ->default(PageTemplate::Standard->value),
            Select::make()
                ->name('card_design')
                ->label('Haber kartı görünümü')
                ->note('Listedeki haberlerin nasıl dizileceğini belirler.')
                ->options(Options::make(collect(app(SiteDesign::class)->options(Family::Card))
                    ->map(fn (string $name, string $id) => Option::make($id, $name))->values()->all()))
                ->default(app(SiteDesign::class)->default(Family::Card))
                ->connectedTo('template', PageTemplate::News->value, ['keepAlive' => true]),
            Input::make()
                ->name('summary')
                ->label('Özet')
                ->type('textarea')
                ->rows(3)
                ->maxLength(300)
                ->note('Sayfa başlığının altında ve arama sonuçlarında kullanılır.')
                ->translatable(),
        ], 'İç sayfalarda başlığın yanında, paylaşımlarda önizleme olarak görünür.');
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()->add(
            Text::make()
                ->field('template')
                ->title('Düzen')
                ->customRender(fn (TwillModelContract $page) => $page->templateEnum()->label()),
        );
    }
}
