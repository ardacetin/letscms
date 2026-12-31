<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\SingletonModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fieldset;
use A17\Twill\Services\Forms\Form;
use App\Design\SiteDesign;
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
                ...$this->themeFields(['map_url' => Input::make()->label('Harita adresi')->placeholder('https://')
                    ->note('Haritadaki "Paylaş" bağlantısı. Boşsa yol tarifi düğmesi görünmez.')]),
            ]))
            ->when($this->textFields() !== [], fn (Form $form) => $form->addFieldset(
                Fieldset::make()->title('Üst menü ve alt bilgi metinleri')->id('texts')->fields($this->textFields()),
            ))
            ->addFieldset(Fieldset::make()->title('Sosyal medya')->id('social')->fields(
                collect(SiteSetting::NETWORKS)->map(
                    fn (string $label, string $key) => Input::make()
                        ->name($key.'_url')->label($label)->placeholder('https://'),
                )->values()->all(),
            ));
    }

    private function textFields(): array
    {
        $text = fn (string $label, int $max) => Input::make()->label($label)->maxLength($max)->translatable();
        $lines = fn (string $label, int $max) => $text($label, $max)->type('textarea')->rows(6);

        return $this->themeFields([
            'tagline' => $text('Kısa tanıtım', 120)->note('Logonun yakınında veya alt bilgide tek cümle.'),
            'signature' => $text('Kapanış cümlesi', 120),
            'donation_text' => $text('Bağış çağrısı metni', 240)->type('textarea')->rows(3),
            'newsletter_text' => $text('Bülten metni', 240)->type('textarea')->rows(3),
            'hours' => $lines('Çalışma saatleri', 600)->note('Her satıra bir gün yazın. Ör. Pazartesi: 09.00 - 18.00'),
            'imprint' => $lines('Künye', 1200)->note('Her satıra bir görev yazın. Ör. Yazı işleri müdürü: Ad Soyad'),
        ]);
    }

    /**
     * Temada seçili üst menü ve alt bilginin kullandığı alanlar. Diğerlerinin
     * kayıtlı değeri silinmez; o görünüm seçilince yeniden açılır.
     *
     * @param  array<string, Input>  $fields
     * @return list<Input>
     */
    private function themeFields(array $fields): array
    {
        $design = app(SiteDesign::class);

        return collect($fields)->filter(fn (Input $field, string $name) => $design->chromeUses($name))
            ->map(fn (Input $field, string $name) => $field->name($name))->values()->all();
    }

    protected function form(?int $id, ?TwillModelContract $item = null): array
    {
        return array_replace(parent::form($id, $item), ['publish' => false, 'translate' => true]);
    }
}
