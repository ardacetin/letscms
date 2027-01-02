<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Entries\Archive;
use App\Entries\Starters;
use App\Entries\Types;
use App\Enums\EntryFieldType as Kind;
use App\Enums\PanelArea;
use App\Http\Controllers\Twill\Concerns\WorksInPanel;
use App\Models\Entry;
use App\Models\Type;
use App\Panel\FormGroup;
use App\Settings\Field;
use App\Support\Seo;
use Illuminate\Contracts\View\View;

/** Yeni içerik türü tanımlama: alanlar, adres ve sitedeki görünüm. */
class TypeController extends ModuleController
{
    use WorksInPanel;

    protected $moduleName = 'types';

    protected $modelTitle = 'İçerik türü';

    /** Bölümün alanları nerede işe yarar? (FormGroup) */
    private const PLACES = [
        'Özel alanlar' => ['icerik', 'Her kayıtta doldurulacak alanlar; kaydın sayfasında ve listede görünür.'],
        'Sitedeki adres ve metinler' => ['acilis', 'Kayıtların listelendiği sayfanın adresi, başlığı ve giriş metni.'],
        'Liste görünümü' => ['icerik', 'Liste sayfasında kayıtların dizilişi.'],
        'Kayıt ekranı' => ['panel', 'Panelde kayıt eklerken görünen ad ve bölümler.'],
        'Arama motoru ve site içi arama' => ['arama', 'Liste sayfasının arama sonuçlarındaki başlığı ve açıklaması.'],
    ];

    protected function panelArea(): PanelArea
    {
        return PanelArea::General;
    }

    protected function setUpController(): void
    {
        $this->setTitleColumnLabel('Ad');
        $this->setTitleFormLabel('Ad');
        $this->setSearchColumns(['title']);
        $this->disablePermalink();
        $this->enableDraftRevisions = true;
        $this->setPreviewView('site.type');
    }

    /** @return list<Field> türün bir alanını tanımlayan satır */
    public static function fieldFields(): array
    {
        $only = fn (Field $field, Kind ...$types) => $field->showWhen('type', Kind::values(...$types));
        $facts = array_filter(Kind::cases(), fn (Kind $type) => $type->fitsOnCard());
        $inGroup = array_filter(Kind::cases(), fn (Kind $type) => $type->fitsInGroup());

        return [
            Field::text('label', 'Alanın adı', 120)->translatable(),
            Field::select('type', 'Alan türü', Kind::options(...))->default(Kind::Text->value),
            $only(Field::textarea('choices', 'Seçenekler', 8000, 5)->translatable()->note('Her satıra bir seçenek yazın. Diğer dillerde aynı sırayla çevirin.'), Kind::Select, Kind::Choices),
            $only(Field::text('unit', 'Birim', 20)->translatable()->note('Sayının yanında görünür, ör. m² veya TL.'), Kind::Number),
            $only(Field::select('related', 'Hangi türün kayıtları seçilsin?', fn () => ['' => 'Seçilmedi'] + app(Types::class)->all()->map(fn (Type $type) => (string) $type->title)->all()), Kind::Relation),
            Field::text('help', 'Panelde görünen yardım metni', 300)->note('Kaydı dolduran kişiye ne yazacağını anlatır; sitede görünmez. Ara başlıkta başlığın altındaki açıklamadır.'),
            Field::toggle('required', 'Doldurulması zorunlu'),
            $only(Field::toggle('card', 'Listede de göster'), ...$facts),
            $only(Field::toggle('child', 'Üstündeki grubun alanı')->note('Önce "Tekrarlanan alan grubu" ekleyin; hemen altına gelen işaretli alanlar her satırda yeniden doldurulur.'), ...$inGroup),
            Field::toggle('hide', 'Sitede gösterme')->note('Yalnızca panelde ve API’de görünür.'),
        ];
    }

    /** @return array<string, list<Field>> */
    public static function groups(): array
    {
        return [
            'Sitedeki adres ve metinler' => [
                Field::text('heading', 'Liste başlığı', 120)->translatable()->note('Ör. Projelerimiz. Boşsa türün adı kullanılır.'),
                Field::text('base', 'Adres', 80)->translatable()->note('Ör. "projeler" yazarsanız liste /projeler, kayıtlar /projeler/ornek adresinde açılır. Boşsa başlıktan üretilir. Değiştirirseniz eski adres yenisine yönlenir.'),
                Field::textarea('intro', 'Listenin üstündeki açıklama', 500)->translatable(),
                Field::toggle('archive', 'Liste sayfası olsun')->note('Kapatırsanız kayıtları bir sayfada "İçerik listesi" bloğuyla gösterebilirsiniz.'),
                Field::toggle('detail', 'Her kaydın kendi sayfası olsun')->note('Ekip üyesi veya müşteri logosu gibi kısa kayıtlarda kapatabilirsiniz.'),
            ],
            'Liste görünümü' => [
                Field::select('layout', 'Dizilim', Type::LAYOUTS),
                Field::select('sort', 'Sıralama', Type::SORTS),
                Field::number('per_page', 'Bir sayfada gösterilecek kayıt', 1, 60),
                Field::toggle('dates', 'Yayın tarihini göster'),
            ],
            'Kayıt ekranı' => [
                Field::text('singular', 'Tek kaydın adı', 60)->note('Ör. Proje. Panelde "Proje ekle" gibi yerlerde görünür.'),
                Field::toggle('categories', 'Kategoriler kullanılsın'),
                Field::toggle('builder', 'Sayfa blokları eklenebilsin'),
            ],
            'Arama motoru ve site içi arama' => [
                Field::text('seo_title', 'Listenin SEO başlığı', 200)->translatable(),
                Field::textarea('seo_description', 'Listenin SEO açıklaması', 320)->translatable(),
                Field::toggle('noindex', 'Liste ve kayıtlar arama motorlarında görünmesin'),
                Field::toggle('hidden', 'Kayıtlar site içi aramada çıkmasın'),
            ],
        ];
    }

    public function getCreateForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Ad'))->note(__('Panel menüsünde görünür, ör. Portfolyo.'))->required(),
            Field::select('starter', 'Hazır alanlar', Starters::NAMES)->default('bos')->note('Seçtiğiniz başlangıçla gelen alanları sonra değiştirebilir, yenilerini ekleyebilirsiniz.')->toTwill(true),
        ]);
    }

    public function getForm(TwillModelContract $model): Form
    {
        $form = parent::getForm($model);
        $custom = Field::repeater('fields', 'Alan', self::fieldFields(), 'label', Type::MAX_FIELDS)->trigger('Alan ekle');

        foreach (['Özel alanlar' => [$custom]] + self::groups() as $title => $fields) {
            $form->addFieldset(FormGroup::make($title, $fields, self::PLACES[$title], true));
        }

        return $form;
    }

    protected function formData($request): array
    {
        // Metinler ayrı çeviri tablosunda değil, türün kendi kaydında dile göre durur.
        return ['disableContentFieldset' => true, 'translate' => true, 'translateTitle' => false, 'controlLanguagesPublication' => false];
    }

    public function preview(int $id): View
    {
        request()->merge(['cmsSaveType' => 'onizleme']);

        return parent::preview($id);
    }

    protected function previewData($item): array
    {
        app(Types::class)->pretend($item);

        return ['preview' => true, 'archive' => Archive::of($item), 'seo' => new Seo(title: $item->listTitle(), indexable: false), 'alternates' => []];
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return parent::additionalIndexTableColumns()
            ->add(Text::make()->field('texts')->title(__('Adres'))
                ->customRender(fn (Type $type) => e('/'.$type->baseIn(config('site.default_locale')))))
            ->add(Text::make()->field('fields')->title(__('Alan sayısı'))->customRender(fn (Type $type) => (string) count($type->fields ?? [])))
            ->add(Text::make()->field('entry_count')->renderHtml()->title(__('Kayıtlar'))->customRender(fn (Type $type) => '<a href="'.e(route('twill.entries.index', ['tur' => $type->id])).'">'.Entry::query()->where('type_id', $type->id)->count().'</a>'));
    }
}
