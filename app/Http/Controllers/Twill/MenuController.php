<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Browser;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use App\Models\Page;

class MenuController extends ModuleController
{
    protected $moduleName = 'menus';

    protected $modelTitle = 'Menü';

    protected function setUpController(): void
    {
        $this->setTitleColumnLabel('Menü');
        $this->disableCreate();
        $this->disableDelete();
        $this->disableBulkDelete();
        $this->disablePublish();
        $this->disableBulkPublish();
        $this->disableRestore();
        $this->disableBulkRestore();
        $this->disableForceDelete();
        $this->disableBulkForceDelete();
        $this->disablePermalink();
        $this->disableBulkEdit();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return parent::getForm($model)->add(
            InlineRepeater::make()
                ->name('items')
                ->label('Bağlantı')
                ->triggerText('Bağlantı ekle')
                ->titleField('label')
                ->fields([
                    Browser::make()
                        ->name('page')
                        ->label('İç sayfa')
                        ->modules([Page::class])
                        ->max(1)
                        ->note('Sayfanın adresi değişse de bağlantı çalışır. Yayında olmayan sayfa menüde görünmez.'),
                    Input::make()
                        ->name('label')
                        ->label('Menü metni')
                        ->maxLength(60)
                        ->note('İç sayfada boş bırakılırsa sayfa başlığı kullanılır. Dış adreste zorunludur.')
                        ->translatable(),
                    Input::make()
                        ->name('url')
                        ->label('Dış adres')
                        ->placeholder('https://')
                        ->note('Yalnızca iç sayfa seçilmediğinde kullanılır.'),
                    ...($model->key === 'header' ? $this->subMenuFields() : []),
                ]),
        );
    }

    /** Alt bağlantıyı üst menü ve site haritası görünümleri kullanır. */
    private function subMenuFields(): array
    {
        return [
            Checkbox::make()
                ->name('child')
                ->label('Üstündeki başlığın alt bağlantısı')
                ->note('Bağlantı, listede kendisinden önce gelen ilk başlığın altında açılır.'),
            Input::make()
                ->name('description')
                ->label('Kısa açıklama')
                ->maxLength(90)
                ->note('Yalnızca geniş açılır menüde görünür.')
                ->translatable(),
        ];
    }

    protected function form(?int $id, ?TwillModelContract $item = null): array
    {
        return array_replace(parent::form($id, $item), [
            'publish' => false,
            'editableTitle' => false,
            'translate' => true,
        ]);
    }
}
