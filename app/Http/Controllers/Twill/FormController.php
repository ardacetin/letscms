<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fieldset;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Enums\FormFieldType;
use App\Enums\PanelArea;
use App\Http\Controllers\Twill\Concerns\WorksInPanel;
use App\Settings\Field;
use App\Support\Seo;

/** Panelden form hazırlama: alanlar, metinler ve alıcılar. */
class FormController extends ModuleController
{
    use WorksInPanel;

    protected $moduleName = 'forms';

    protected $modelTitle = 'Form';

    protected function panelArea(): PanelArea
    {
        return PanelArea::Forms;
    }

    protected function setUpController(): void
    {
        $this->setTitleColumnLabel('Form adı');
        $this->setTitleFormLabel('Form adı (yalnızca panelde ve bildirim e-postasında görünür)');
        $this->setSearchColumns(['title']);
        $this->disablePermalink();
        $this->enableDraftRevisions = true;
        $this->setPreviewView('site.form');
    }

    /** @return list<Field> */
    public static function questionFields(): array
    {
        return [
            Field::text('label', 'Soru veya alan adı', 120)->translatable(),
            Field::select('type', 'Alan türü', FormFieldType::options())->default('metin'),
            Field::toggle('required', 'Doldurulması zorunlu'),
            Field::text('help', 'Yardım metni', 200)->translatable(),
            Field::number('max', 'En fazla karakter', 10, 5000)->note('Boşsa türün kendi sınırı geçerlidir.'),
            Field::textarea('choices', 'Seçenekler', 2000, 4)->translatable()->note('Yalnızca açılır listede kullanılır. Her satıra bir seçenek yazın.'),
        ];
    }

    /** @return array<string, list<Field>> */
    public static function groups(): array
    {
        return [
            'Bildirim' => [
                Field::textarea('recipients', 'Alıcı e-posta adresleri', 1000, 2)->note('Birden çok adresi virgülle ayırın. Boşsa form gönderilemez.'),
                Field::text('subject', 'E-posta konusu', 120)->translatable()->note('Boşsa "Web sitesinden yeni mesaj" yazılır.'),
            ],
            'Ziyaretçinin gördüğü metinler' => [
                Field::text('heading', 'Başlık', 120)->translatable()->note('Boş bırakılan metinlerde hazır karşılığı kullanılır.'),
                Field::textarea('intro', 'Açıklama', 500)->translatable(),
                Field::text('button', 'Gönderme düğmesi', 40)->translatable(),
                Field::textarea('success', 'Başarı mesajı', 300)->translatable(),
                Field::textarea('error', 'Gönderilemedi mesajı', 300)->translatable(),
            ],
        ];
    }

    public function getForm(TwillModelContract $model): Form
    {
        $form = parent::getForm($model);
        $form->add(Field::repeater('fields', 'Alan', self::questionFields(), 'label', 20)->trigger('Alan ekle')->toTwill());

        foreach (self::groups() as $title => $fields) {
            $form->addFieldset(Fieldset::make()->title($title)->id(str($title)->slug())->fields(array_map(fn (Field $field) => $field->toTwill(true), $fields)));
        }

        return $form;
    }

    protected function formData($request): array
    {
        // Metinler ayrı çeviri tablosunda değil, formun kendi kaydında dile göre durur.
        return ['translate' => true, 'translateTitle' => false, 'controlLanguagesPublication' => false];
    }

    protected function previewData($item): array
    {
        return ['preview' => true, 'form' => $item, 'seo' => new Seo(title: (string) $item->title, indexable: false), 'alternates' => []];
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()
            ->add(Text::make()->field('recipients')->title('Alıcılar')
                ->customRender(fn (TwillModelContract $form) => e(implode(', ', $form->recipientList()) ?: 'tanımlı değil')))
            ->add(Text::make()->field('fields')->title('Alan sayısı')
                ->customRender(fn (TwillModelContract $form) => (string) count($form->fields ?? [])));
    }
}
