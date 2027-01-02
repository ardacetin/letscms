<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Checkbox;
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
use App\Models\Form as FormModel;
use App\Models\Page;
use App\Support\PageTree;
use App\Support\SiteUrls;
use Illuminate\Support\Str;

class PageController extends ModuleController
{
    use EditsContent;

    protected $moduleName = 'pages';

    protected function setUpController(): void
    {
        $this->setUpContent(__('Sayfa'), __('Sayfa başlığı'));
        $this->setPermalinkBase('');
        $this->eagerLoadListingRelations(['translations', 'slugs', 'medias', 'children', 'parent.translations']);
    }

    public function getForm(TwillModelContract $model): Form
    {
        return $this->contentForm(parent::getForm($model), [
            Select::make()
                ->name('template')
                ->label(__('Sayfa düzeni'))
                ->note(__('Ana sayfa, haber listesi ve iletişim düzenleri sitede birer kez kullanılabilir.'))
                ->options(Options::make(array_map(
                    fn (PageTemplate $template) => Option::make($template->value, $template->label()),
                    PageTemplate::cases(),
                )))
                ->default(PageTemplate::Standard->value),
            // Twill formu "parent_id" adını kendi ağaç özelliği için ayırır ve seçimin üstüne yazar.
            Select::make()
                ->name('ust_sayfa')
                ->label(__('Üst sayfa'))
                ->note(__('Sayfanın adresi üst sayfanın adresiyle başlar, ör. /kurumsal/ekibimiz. Değişince eski adres yenisine yönlenir.'))
                ->placeholder(__('Yok, ana düzeyde'))
                ->clearable()
                ->options(Options::make(collect(app(PageTree::class)->parentChoices($model->id))
                    ->map(fn (string $title, int $id) => Option::make($id, $title))->values()->all()))
                ->connectedTo('template', [PageTemplate::Standard->value, PageTemplate::Contact->value], ['keepAlive' => true]),
            Select::make()
                ->name('form_id')
                ->label(__('Sayfadaki form'))
                ->note(__('Formlar bölümünde hazırlanan bir form. İletişim düzeninde boş bırakılırsa ilk form görünür.'))
                ->placeholder(__('Seçilmedi'))
                ->clearable()
                ->options(Options::make(FormModel::query()->orderBy('id')->get()
                    ->map(fn (FormModel $form) => Option::make($form->id, $form->title.($form->published ? '' : __(' (yayında değil)'))))->all()))
                ->connectedTo('template', [PageTemplate::Standard->value, PageTemplate::Contact->value], ['keepAlive' => true]),
            Select::make()
                ->name('card_design')
                ->label(__('Haber kartı görünümü'))
                ->note(__('Listedeki haberlerin nasıl dizileceğini belirler.'))
                ->options(Options::make(collect(app(SiteDesign::class)->choices(Family::Card))
                    ->map(fn (string $name, string $id) => Option::make($id, $name))->values()->all()))
                ->default(SiteDesign::SITE_DEFAULT)
                ->connectedTo('template', PageTemplate::News->value, ['keepAlive' => true]),
            Input::make()
                ->name('summary')
                ->label(__('Özet'))
                ->type('textarea')
                ->rows(3)
                ->maxLength(300)
                ->note(__('Sayfa başlığının altında ve arama sonuçlarında kullanılır.'))
                ->translatable(),
            Checkbox::make()
                ->name('hide_title')
                ->label(__('Sayfa başlığını gösterme'))
                ->note(__('Sayfa bir görselle veya kendi başlığıyla açılıyorsa işaretleyin. Başlık arama motorlarına ve ekran okuyuculara yine bildirilir; kapak görseli ve özet de sayfada görünmez.'))
                ->connectedTo('template', PageTemplate::Standard->value, ['keepAlive' => true]),
        ], __('İç sayfalarda başlığın yanında, paylaşımlarda önizleme olarak görünür.'));
    }

    /** Formun üstündeki adres; dil ön ekini ve üst sayfaları içerir. */
    protected function getLocalizedPermalinkBase(): array
    {
        $id = $this->request->route('page');
        $page = $id === null ? null : Page::withTrashed()->find($id);
        $urls = app(SiteUrls::class);

        return $page === null || $page->isHome() ? [] : collect(getLocales())
            ->mapWithKeys(fn (string $locale) => [$locale => trim(Str::beforeLast((string) $urls->page($page, $locale), '/'), '/')])
            ->filter()->all();
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()->add(
            Text::make()
                ->field('template')
                ->title(__('Düzen'))
                ->customRender(fn (TwillModelContract $page) => $page->templateEnum()->label()),
        )->add(
            Text::make()
                ->field('parent_id')
                ->title(__('Üst sayfa'))
                ->customRender(fn (TwillModelContract $page) => e((string) $page->parent?->title)),
        );
    }
}
