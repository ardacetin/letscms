<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Enums\FormFieldType;
use App\Enums\PanelArea;
use App\Forms\Condition;
use App\Forms\Templates;
use App\Forms\Upload;
use App\Http\Controllers\Twill\Concerns\WorksInPanel;
use App\Models\Form as FormModel;
use App\Models\Page;
use App\Panel\FormGroup;
use App\Settings\Field;
use App\Support\Seo;

/** Panelden form hazırlama: alanlar, metinler ve alıcılar. */
class FormController extends ModuleController
{
    use WorksInPanel;

    protected $moduleName = 'forms';

    protected $modelTitle = 'Form';

    /** Bölümün alanları nerede işe yarar? (FormGroup) */
    private const PLACES = [
        'Sorular' => ['icerik', 'Ziyaretçinin dolduracağı alanlar. Formu bir sayfada göstermek için sayfaya "Form" bloğu ekleyin.'],
        'Bildirim e-postası' => ['eposta', 'Form doldurulunca size gelen e-posta.'],
        'Otomatik yanıt' => ['eposta', 'Formu dolduran kişiye giden teşekkür e-postası.'],
        'Yanıtların saklanması' => ['panel', 'Yanıtlar panelde Form yanıtları ekranında durur.'],
        'Süre ve sınır' => ['icerik', 'Süre dolunca veya sınıra ulaşılınca sitede formun yerine kapanış metni görünür.'],
        'Ziyaretçinin gördüğü metinler' => ['icerik', 'Formun üstünde, düğmesinde ve gönderimden sonra görünen metinler.'],
    ];

    protected function panelArea(): PanelArea
    {
        return PanelArea::Forms;
    }

    protected function setUpController(): void
    {
        $this->setTitleColumnLabel(__('Form adı'));
        $this->setTitleFormLabel(__('Form adı (yalnızca panelde ve bildirim e-postasında görünür)'));
        $this->setSearchColumns(['title']);
        $this->disablePermalink();
        $this->enableDuplicate();
        $this->enableDraftRevisions = true;
        $this->setPreviewView('site.form');
    }

    /**
     * @param  ?FormModel  $form  koşulda seçilebilecek sorular bu formun kayıtlı sorularıdır
     * @return list<Field>
     */
    public static function questionFields(?FormModel $form = null): array
    {
        $only = fn (Field $field, FormFieldType ...$types) => $field->showWhen('type', FormFieldType::values(...$types));
        $text = array_filter(FormFieldType::cases(), fn (FormFieldType $type) => $type->isText());

        return [
            Field::text('label', 'Soru veya alan adı', 200)->translatable(),
            Field::select('type', 'Alan türü', FormFieldType::options(...))->default('metin'),
            Field::toggle('required', 'Doldurulması zorunlu'),
            Field::textarea('help', 'Yardım metni', 500, 2)->translatable()->note('Sorunun altında görünür. Ara başlıkta ve yeni adımda açıklama metnidir.'),
            $only(Field::textarea('choices', 'Seçenekler', 4000, 5)->translatable()->note('Her satıra bir seçenek yazın. Güvenlik sorusunda kabul edilecek yanıtları yazın.'),
                FormFieldType::Select, FormFieldType::Radio, FormFieldType::Choices, FormFieldType::Quiz),
            $only(Field::text('placeholder', 'Kutudaki örnek metin', 120)->translatable()->note('Yazmaya başlayınca kaybolur; soruyu buraya yazmayın.'), ...$text),
            $only(Field::number('max', 'En fazla karakter', 10, 5000)->note('Boşsa türün kendi sınırı geçerlidir.'), ...$text),
            $only(Field::number('low', 'En küçük sayı', -1000000, 1000000), FormFieldType::Number, FormFieldType::Scale),
            $only(Field::number('high', 'En büyük sayı', -1000000, 1000000)->note('Boşsa yıldızda 5, ölçekte 0–10 kullanılır. Yıldız ve ölçekte en çok 11 basamak olabilir.'),
                FormFieldType::Number, FormFieldType::Scale, FormFieldType::Rating),
            $only(Field::text('low_label', 'En küçük değerin anlamı', 60)->translatable(), FormFieldType::Scale),
            $only(Field::text('high_label', 'En büyük değerin anlamı', 60)->translatable(), FormFieldType::Scale),
            $only(Field::select('dates', 'Seçilebilecek tarihler', ['' => 'Bütün tarihler', 'gelecek' => 'Bugün ve sonrası', 'gecmis' => 'Bugün ve öncesi']), FormFieldType::Date),
            $only(Field::select('file_kind', 'Kabul edilen dosyalar', ['' => 'Belge ve görsel', 'belge' => 'Yalnızca belge (PDF, Word, Excel)', 'gorsel' => 'Yalnızca görsel (JPG, PNG, WebP, HEIC)']), FormFieldType::File),
            $only(Field::number('file_size', 'Dosya başına en fazla (MB)', 1, 10)->note('Dosyalar bildirim e-postasına eklenir. Bir gönderimdeki dosyaların toplamı en fazla :size MB olabilir.', ['size' => (string) Upload::total()]), FormFieldType::File),
            $only(Field::number('file_count', 'En fazla dosya sayısı', 1, 5), FormFieldType::File),
            $only(Field::text('param', 'Adresteki değişken adı', 40)->rules('regex:/^[A-Za-z0-9_-]+$/')
                ->note('Örneğin "kampanya" yazarsanız /iletisim?kampanya=bahar adresinden gelen gönderimde "bahar" yazar. Ziyaretçi bu alanı görmez.'), FormFieldType::Hidden),
            Field::select('width', 'Genişlik', ['' => 'Tam satır', 'yarim' => 'Yarım satır']),
            Field::select('when_field', 'Şu soruya bağlı göster', fn () => ['' => 'Her zaman göster'] + self::sources($form))
                ->note('Listede formun kayıtlı soruları görünür; yeni eklenen soru için önce formu kaydedin. Bağlı olunan soru bu alandan önce gelmelidir.'),
            Field::select('when_rule', 'Koşul', Condition::RULES)->default('esit')->showWhenFilled('when_field'),
            Field::textarea('when_value', 'Beklenen yanıtlar', 500, 2)->note('Her satıra bir yanıt; seçenekleri varsayılan dildeki yazılışıyla yazın. "Yanıtlandıysa" ve "yanıtlanmadıysa" için boş bırakın.')->showWhenFilled('when_field'),
        ];
    }

    /** @return array<string, string> soru kimliği => adı */
    private static function sources(?FormModel $form): array
    {
        return collect($form->fields ?? [])
            ->reject(fn (array $field) => in_array($field['type'] ?? '', FormFieldType::values(FormFieldType::Section, FormFieldType::Page, FormFieldType::Quiz), true))
            ->mapWithKeys(fn (array $field) => [(string) ($field['id'] ?? '') => (string) ($field['label'][config('site.default_locale')] ?? '')])
            ->filter()->all();
    }

    /** @return array<string, list<Field>> */
    public static function groups(): array
    {
        return [
            'Bildirim e-postası' => [
                Field::textarea('recipients', 'Alıcı e-posta adresleri', 1000, 2)->note('Birden çok adresi virgülle ayırın. Boşsa form gönderilemez.'),
                Field::text('subject', 'E-posta konusu', 120)->translatable()->note('Boşsa formun adı yazılır.'),
            ],
            'Otomatik yanıt' => [
                Field::toggle('reply_enabled', 'Formu dolduran kişiye e-posta gönder')
                    ->note('İleti, formdaki ilk "E-posta" alanına yazılan adrese gider. Kişinin yazdıkları iletiye konmaz.'),
                Field::text('reply_subject', 'Yanıtın konusu', 120)->translatable()->showWhen('reply_enabled', true),
                Field::textarea('reply_text', 'Yanıt metni', 3000, 6)->translatable()->showWhen('reply_enabled', true),
            ],
            'Yanıtların saklanması' => [
                Field::toggle('no_store', 'Bu formun yanıtlarını panelde saklama')
                    ->note('Yanıtlar yalnızca e-postayla gider. Sağlık bilgisi gibi özel nitelikli veri soran formlarda açın.'),
            ],
            'Süre ve sınır' => [
                Field::date('opens_at', 'Açılış zamanı')->note('Boş bırakılan sınır uygulanmaz.'),
                Field::date('closes_at', 'Kapanış zamanı'),
                Field::number('max_submissions', 'En fazla gönderim', 1, 100000)->note('Bu sayıya ulaşılınca form kendiliğinden kapanır. Yanıtları silmek sayıyı değiştirmez.'),
                Field::textarea('closed', 'Form kapalıyken görünen metin', 300)->translatable(),
            ],
            'Ziyaretçinin gördüğü metinler' => [
                Field::text('heading', 'Başlık', 120)->translatable()->note('Boş bırakılan metinlerde hazır karşılığı kullanılır.'),
                Field::textarea('intro', 'Açıklama', 500)->translatable(),
                Field::text('button', 'Gönderme düğmesi', 40)->translatable(),
                Field::textarea('success', 'Başarı mesajı', 300)->translatable(),
                Field::textarea('error', 'Gönderilemedi mesajı', 300)->translatable(),
                Field::select('success_page', 'Gönderimden sonra açılacak sayfa', fn () => ['' => 'Aynı sayfada kal'] + Page::query()->with('translations')->orderBy('id')->get()
                    ->mapWithKeys(fn (Page $page) => [(string) $page->id => (string) $page->title])->all())
                    ->note('Seçilen sayfa yayında değilse başarı mesajı gösterilir.'),
            ],
        ];
    }

    /** Yeni form hazır bir şablonla açılabilir. */
    public function getCreateForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Form adı'))->note(__('Yalnızca panelde ve bildirim e-postasında görünür.'))->required(),
            Field::select('template', 'Başlangıç', Templates::NAMES)->default('iletisim')->note('Sorular siteye açık bütün dillerde hazır gelir; hepsini sonra değiştirebilirsiniz.')->toTwill(true),
        ]);
    }

    public function getForm(TwillModelContract $model): Form
    {
        $form = parent::getForm($model);
        $questions = Field::repeater('fields', 'Alan', self::questionFields($model instanceof FormModel ? $model : null), 'label', FormModel::MAX_FIELDS)->trigger('Alan ekle');

        foreach (['Sorular' => [$questions]] + self::groups() as $title => $fields) {
            $form->addFieldset(FormGroup::make($title, $fields, self::PLACES[$title], true));
        }

        return $form;
    }

    protected function formData($request): array
    {
        // Metinler ayrı çeviri tablosunda değil, formun kendi kaydında dile göre durur.
        return ['disableContentFieldset' => true, 'translate' => true, 'translateTitle' => false, 'controlLanguagesPublication' => false];
    }

    protected function previewData($item): array
    {
        return ['preview' => true, 'form' => $item, 'seo' => new Seo(title: (string) $item->title, indexable: false), 'alternates' => []];
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()
            ->add(Text::make()->field('recipients')->title(__('Alıcılar'))
                ->customRender(fn (TwillModelContract $form) => e(implode(', ', $form->recipientList()) ?: __('tanımlı değil'))))
            ->add(Text::make()->field('fields')->title(__('Alan sayısı'))
                ->customRender(fn (TwillModelContract $form) => (string) count($form->fields ?? [])))
            ->add(Text::make()->field('submissions')->title(__('Gönderim'))
                ->customRender(fn (TwillModelContract $form) => $form->submissions.($form->option('max_submissions') ? ' / '.$form->option('max_submissions') : '')
                    .($form->isOpen() ? '' : ' ('.__('gönderime kapalı').')')));
    }
}
