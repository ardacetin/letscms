<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Design\SiteDesign;
use App\Enums\ArticleType;
use App\Http\Controllers\Twill\Concerns\EditsContent;
use App\Support\SiteTime;
use App\Support\SiteUrls;

class ArticleController extends ModuleController
{
    use EditsContent;

    protected $moduleName = 'articles';

    protected $defaultOrders = ['publish_start_date' => 'desc'];

    protected function setUpController(): void
    {
        $this->setUpContent(__('Haber'), __('Haber başlığı'));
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
                ->label(__('Tür'))
                ->options($this->typeOptions())
                ->default(ArticleType::News->value),
            ...$this->categoryField(),
            Input::make()
                ->name('summary')
                ->label(__('Özet'))
                ->type('textarea')
                ->rows(3)
                ->maxLength(300)
                ->note(__('Haber listesinde ve arama sonuçlarında görünür.'))
                ->translatable(),
            Input::make()
                ->name('author_name')
                ->label(__('Yazar'))
                ->maxLength(120)
                ->note(__('Köşe yazısı ve röportajlarda doldurun. Boş bırakılabilir.')),
            Input::make()
                ->name('author_title')
                ->label(__('Yazarın görevi'))
                ->maxLength(120)
                ->translatable(),
            Medias::make()
                ->name('author')
                ->label(__('Yazarın fotoğrafı'))
                ->fieldNote(__('Kare görsel. Boşsa adın baş harfleri görünür.'))
                ->withoutVideoUrl()->withoutCaption()->max(1),
        ], __('Listede ve haberin başında görünür.'));
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()
            ->add(Text::make()->field('type')->title(__('Tür'))
                ->customRender(fn (TwillModelContract $article) => $article->typeEnum()->label()))
            ->add(Text::make()->field('publish_start_date')->title(__('Yayın tarihi'))->sortable()
                ->customRender(fn (TwillModelContract $article) => SiteTime::local($article->publish_start_date)?->format('d.m.Y H:i') ?? ''));
    }

    /** Kategoriler İçerik seçenekleri bölümünde tanımlıdır; tanımlı değilse alan görünmez. */
    private function categoryField(): array
    {
        $design = app(SiteDesign::class);
        $locale = config('site.default_locale');

        return $design->categories() === [] ? [] : [
            Select::make()->name('category')->label(__('Kategori'))->clearable()
                ->options(Options::make(array_map(
                    fn (string $key) => Option::make($key, $design->category($key, $locale)['label']),
                    array_keys($design->categories()),
                ))),
        ];
    }

    private function typeOptions(): Options
    {
        return Options::make(array_map(
            fn (ArticleType $type) => Option::make($type->value, $type->label()),
            ArticleType::cases(),
        ));
    }
}
