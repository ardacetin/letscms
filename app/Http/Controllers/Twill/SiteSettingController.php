<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\SingletonModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fieldset;
use A17\Twill\Services\Forms\Form;
use App\Models\SiteSetting;

class SiteSettingController extends SingletonModuleController
{
    protected $moduleName = 'siteSettings';

    protected $modelTitle = 'Site ayarları';

    protected function setUpController(): void
    {
        $this->setTitleColumnKey('name');
        $this->setTitleFormLabel('Site adı');
        $this->disablePermalink();
        $this->disablePublish();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return parent::getForm($model)
            ->addFieldset(Fieldset::make()->title('Kurumsal kimlik')->id('identity')->fields([
                Medias::make()->name('logo')->label('Logo')
                    ->fieldNote('Saydam zeminli PNG veya WebP. Boş bırakılırsa site adı yazıyla görünür.')
                    ->withoutVideoUrl()->withoutCaption()->max(1),
                Medias::make()->name('favicon')->label('Site simgesi (favicon)')
                    ->fieldNote('Kare PNG, en az 192 × 192 piksel.')
                    ->withoutVideoUrl()->withoutCaption()->max(1),
                Medias::make()->name('share')->label('Varsayılan paylaşım görseli')
                    ->fieldNote('1200 × 630 piksel. Kendi görseli olmayan sayfalarda kullanılır.')
                    ->withoutVideoUrl()->withoutCaption()->max(1),
            ]))
            ->addFieldset(Fieldset::make()->title('İletişim bilgileri')->id('contact')->fields([
                Input::make()->name('email')->label('E-posta')->type('email')
                    ->note('Sitede görünür. İletişim formunun alıcısı kurulum ayarlarından (CONTACT_RECIPIENT) gelir.'),
                Input::make()->name('phone')->label('Telefon'),
                Input::make()->name('address')->label('Adres')->type('textarea')->rows(3),
            ]))
            ->addFieldset(Fieldset::make()->title('Sosyal medya')->id('social')->fields(
                collect(SiteSetting::NETWORKS)->map(
                    fn (string $label, string $key) => Input::make()
                        ->name($key.'_url')->label($label)->placeholder('https://'),
                )->values()->all(),
            ));
    }

    protected function form(?int $id, ?TwillModelContract $item = null): array
    {
        return array_replace(parent::form($id, $item), ['publish' => false]);
    }
}
