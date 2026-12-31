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
use App\Enums\ArticleType;
use App\Http\Controllers\Twill\Concerns\EditsContent;
use App\Support\SiteUrls;

class ArticleController extends ModuleController
{
    use EditsContent;

    protected $moduleName = 'articles';

    protected $defaultOrders = ['publish_start_date' => 'desc'];

    protected function setUpController(): void
    {
        $this->setUpContent('Haber', 'Haber başlığı');
    }

    /** Adres, "Haber listesi" sayfasının dile göre güncel adresini izler. */
    protected function getLocalizedPermalinkBase(): array
    {
        return collect(getLocales())
            ->mapWithKeys(fn (string $locale) => [$locale => app(SiteUrls::class)->newsBase($locale)])
            ->all();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return $this->contentForm(parent::getForm($model), [
            Select::make()
                ->name('type')
                ->label('Tür')
                ->options($this->typeOptions())
                ->default(ArticleType::News->value),
            Input::make()
                ->name('summary')
                ->label('Özet')
                ->type('textarea')
                ->rows(3)
                ->maxLength(300)
                ->note('Haber listesinde ve arama sonuçlarında görünür.')
                ->translatable(),
        ], 'Listede ve haberin başında görünür.');
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()
            ->add(Text::make()->field('type')->title('Tür')
                ->customRender(fn (TwillModelContract $article) => $article->typeEnum()->label()))
            ->add(Text::make()->field('publish_start_date')->title('Yayın tarihi')->sortable()
                ->customRender(fn (TwillModelContract $article) => $article->publish_start_date?->format('d.m.Y H:i') ?? ''));
    }

    private function typeOptions(): Options
    {
        return Options::make(array_map(
            fn (ArticleType $type) => Option::make($type->value, $type->label()),
            ArticleType::cases(),
        ));
    }
}
