<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\DatePicker;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use App\Design\Data\Hero as HeroData;
use App\Design\Data\NewsItem;
use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\Article;
use App\Support\Picture;
use App\Support\SiteTime;
use App\View\Components\Twill\BlockComponent;
use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/** On beş görünümlü tek açılış bloğu. Görünümler: config/designs.php. */
class Hero extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Açılış alanı');
    }

    public static function getBlockIcon(): string
    {
        return 'image-text';
    }

    public static function getCrops(): array
    {
        return [
            'hero_image' => [
                // Panel sekmede anahtarın kendisini gösterir; bu yüzden anahtar Türkçedir.
                'default' => [['name' => 'default', 'ratio' => 5 / 4, 'minValues' => ['width' => 1000, 'height' => 800]]],
                'yatay' => [['name' => 'yatay', 'ratio' => 16 / 9, 'minValues' => ['width' => 1600, 'height' => 900]]],
            ],
            'hero_gallery' => ['default' => [['name' => 'default', 'ratio' => 0]]],
            'slide_image' => ['default' => [['name' => 'default', 'ratio' => 16 / 9, 'minValues' => ['width' => 1200, 'height' => 675]]]],
        ];
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        $for = fn (object $field, string $name) => static::onlyFor($field, app(DesignRegistry::class)->using(Family::Hero, $name));

        return Form::make([
            static::designField(Family::Hero, __('Görünüm değişince yazdıklarınız silinmez; kullanılmayan alanlar yalnızca gizlenir.')),
            Input::make()->name('title')->label(__('Başlık'))->maxLength(120)->translatable()
                ->note(__('Boş bırakılan dilde bu blok görünmez.')),
            Input::make()->name('text')->label(__('Kısa metin'))->type('textarea')->rows(3)->maxLength(300)->translatable(),
            $for(Medias::make()->name('hero_image')->label(__('Görsel'))->withoutVideoUrl()->withoutCaption()->max(1)
                ->fieldNote(__('En az 1600 piksel genişlik. Kırpma penceresinde "Default" 5:4, "Yatay" 16:9 alandır; görünüm uygun olanı kullanır.')), 'image'),
            $for(Medias::make()->name('hero_gallery')->label(__('Ek görseller'))->withoutVideoUrl()->withoutCaption()->max(5)
                ->fieldNote(__('Ortalanmış başlık ve proje vitrini ilk ikisini, mozaik beşini kullanır.')), 'gallery'),
            $for(InlineRepeater::make()->name('facts')->label(__('Kısa bilgi'))->triggerText(__('Bilgi ekle'))
                ->titleField('label')->hideTitlePrefix()->max(6)
                ->fields([
                    Input::make()->name('value')->label(__('Değer'))->maxLength(60)->translatable()->note(__('Ör. 1.240 veya "Rıhtım meydanı"')),
                    Input::make()->name('label')->label(__('Açıklama'))->maxLength(60)->translatable(),
                ]), 'facts'),
            $for(InlineRepeater::make()->name('slides')->label(__('Slayt'))->triggerText(__('Slayt ekle'))
                ->titleField('title')->hideTitlePrefix()->max(6)
                ->fields([
                    Input::make()->name('title')->label(__('Başlık'))->maxLength(90)->translatable()
                        ->note(__('Başlığı veya görseli boş olan slayt görünmez.')),
                    Input::make()->name('text')->label(__('Metin'))->type('textarea')->rows(2)->maxLength(200)->translatable(),
                    Medias::make()->name('slide_image')->label(__('Görsel'))->withoutVideoUrl()->withoutCaption()->max(1),
                    ...static::linkFields(),
                ]), 'slides'),
            $for(DatePicker::make()->name('event_start')->label(__('Etkinlik başlangıcı'))->time24h()->allowClear(), 'event'),
            $for(DatePicker::make()->name('event_end')->label(__('Etkinlik bitişi'))->time24h()->allowClear()
                ->note(__('Boş bırakılabilir.')), 'event'),
            $for(Input::make()->name('event_place')->label(__('Etkinlik yeri'))->maxLength(120)->translatable(), 'event'),
            $for(Input::make()->name('campaign_raised')->label(__('Toplanan tutar (TL)'))->type('number')->min(0), 'campaign'),
            $for(Input::make()->name('campaign_goal')->label(__('Hedef tutar (TL)'))->type('number')->min(0)
                ->note(__('Hedef boşsa ilerleme çubuğu görünmez.')), 'campaign'),
            $for(InlineRepeater::make()->name('links')->label(__('Hızlı bağlantı'))->triggerText(__('Hızlı bağlantı ekle'))
                ->titleField('link_label')->hideTitlePrefix()->max(6)->fields(static::linkFields()), 'links'),
            ...array_map(fn (object $field) => $for($field, 'link'), static::linkFields(__('Düğme metni'))),
        ]);
    }

    public function getValidationRules(): array
    {
        return [
            ...static::designRule(Family::Hero),
            ...static::linkRules(),
            'event_start' => ['nullable', 'date'],
            'event_end' => ['nullable', 'date', function (string $attribute, mixed $value, Closure $fail) {
                $start = self::moment(request()->input(preg_replace('/event_end$/', 'event_start', $attribute)));

                if ($start && self::moment($value)?->isBefore($start)) {
                    $fail(__('Etkinlik bitişi başlangıçtan önce olamaz.'));
                }
            }],
            'campaign_raised' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'campaign_goal' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    public function getTranslatableValidationRules(): array
    {
        return ['title' => ['nullable', 'string', 'max:120'], 'text' => ['nullable', 'string', 'max:300']];
    }

    public function render(): View
    {
        $design = app(SiteDesign::class);
        $id = $design->resolve(Family::Hero, $this->input('design'));

        return view('blocks.hero', [
            'hero' => $this->hero(app(DesignRegistry::class)->find(Family::Hero, $id)['fields'], $design),
            'design' => $design->view(Family::Hero, $id),
        ]);
    }

    /** @param list<string> $fields görünümün kullandığı alanlar; diğerleri hiç okunmaz */
    private function hero(array $fields, SiteDesign $design): ?HeroData
    {
        $title = $this->text('title');

        if ($title === '') {
            return null;
        }

        $uses = fn (string $field) => in_array($field, $fields, true);
        $image = $uses('image') ? $this->picture('hero_image') : null;

        return new HeroData(
            title: $title,
            text: $this->text('text'),
            link: $uses('link') ? $this->link() : null,
            image: $image,
            // Bu kırpım eklenmeden önce kaydedilmiş görselde ilk kırpım kullanılır.
            wide: $image === null ? null : $this->picture('hero_image', 'yatay', [800, 1280, 1920, 2560]) ?? $image,
            gallery: $uses('gallery') ? Picture::all($this->block, 'hero_gallery', [480, 960, 1440]) : [],
            facts: $uses('facts') ? $this->items('facts', fn ($item) => [
                'value' => trim((string) $item->translatedInput('value')),
                'label' => trim((string) $item->translatedInput('label')),
            ], 'value') : [],
            slides: $uses('slides') ? $this->items('slides', fn ($item) => [
                'title' => trim((string) $item->translatedInput('title')),
                'text' => trim((string) $item->translatedInput('text')),
                'picture' => Picture::for($item, 'slide_image', [640, 1024, 1600]),
                'link' => static::linkFor($item),
            ], 'title', 'picture') : [],
            links: $uses('links') ? $this->items('links', fn ($item) => static::linkFor($item) ?? [], 'url') : [],
            event: $uses('event') ? $this->event() : null,
            campaign: $uses('campaign') ? $this->campaign() : null,
            articles: $uses('articles') ? NewsItem::list(Article::query()->publicListing()->limit(5)->get()) : [],
            search: $uses('search') ? $design->service('search') : null,
            tag: $this->headingTag(),
        );
    }

    /** Verilen alanlarından biri boş olan satır görünmez. */
    private function items(string $repeater, Closure $map, string ...$required): array
    {
        return $this->repeater($repeater)->map(fn ($row) => $map($row->renderData->block))
            ->filter(fn (array $item) => Collection::make($required)->every(fn (string $key) => filled($item[$key] ?? null)))
            ->values()->all();
    }

    private function event(): ?array
    {
        $start = self::moment($this->input('event_start'));

        if ($start === null) {
            return null;
        }

        $end = self::moment($this->input('event_end'));

        return [
            'start' => $start,
            'end' => $end,
            'place' => $this->text('event_place'),
            'past' => ($end ?? $start->copy()->endOfDay())->isPast(),
        ];
    }

    private function campaign(): ?array
    {
        $goal = (float) $this->input('campaign_goal');
        $raised = max(0, (float) $this->input('campaign_raised'));

        return $goal <= 0 ? null : [
            'raised' => $raised,
            'goal' => $goal,
            'percent' => (int) min(100, floor($raised / $goal * 100)),
        ];
    }

    /** Twill tarihi UTC olarak saklar; sitede kurulumun saat dilimi gösterilir. */
    private static function moment(mixed $value): ?CarbonInterface
    {
        return is_string($value) || $value instanceof DateTimeInterface ? SiteTime::local($value) : null;
    }
}
