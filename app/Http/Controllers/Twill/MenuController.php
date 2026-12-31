<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Browser;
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
                ->hideTitlePrefix()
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
                ]),
        );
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
