<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Color;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Support\Picture;
use App\Support\RichText as RichTextRenderer;
use App\Support\VideoUrl;
use App\Tools\Consent;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class Columns extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Sütunlar');
    }

    public static function getBlockIcon(): string
    {
        return 'b-text-2col';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    /** On iki eşit parçadan kaçını kaplar. */
    public const WIDTHS = ['2' => '1/6', '3' => '1/4', '4' => '1/3', '5' => '5/12', '6' => '1/2', '7' => '7/12', '8' => '2/3', '9' => '3/4', '10' => '5/6', '12' => 'Tam satır'];

    public static function getCrops(): array
    {
        return ['column_image' => [
            'default' => [['name' => 'default', 'ratio' => 4 / 3, 'minValues' => ['width' => 640, 'height' => 480]]],
            'dogal' => [['name' => 'dogal', 'ratio' => 0]],
        ]];
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable()
                ->note(__('Sütunlar telefonda alt alta dizilir.')),
            Select::make()->name('look')->label(__('Görsellerin yeri'))->default('')->options(Options::make([
                Option::make('', __('Metnin üstünde, 4:3 kırpılmış')), Option::make('dogal', __('Metnin üstünde, kendi oranında')), Option::make('kart', __('Metnin arkasında (kart)')), Option::make('kutu', __('Metnin üstünde, sütunlar renkli kutuda')),
            ])),
            Color::make()->name('box_color')->label(__('Kutu rengi'))->note(__('Boş bırakılırsa sitenin açık bant rengi kullanılır. Yazının rengi kendiliğinden seçilir.'))
                ->connectedTo('look', 'kutu', ['keepAlive' => true]),
            Checkbox::make()->name('centered')->label(__('Sütunların içini ortala')),
            Checkbox::make()->name('middle')->label(__('Kısa sütunu dikeyde ortala')),
            InlineRepeater::make()->name('columns')->label(__('Sütun'))->triggerText(__('Sütun ekle'))
                ->titleField('title')->hideTitlePrefix()->max(24)
                ->fields([
                    Input::make()->name('title')->label(__('Sütun başlığı'))->maxLength(160)->translatable(),
                    Wysiwyg::make()->name('text')->label(__('Metin'))->toolbarOptions(RichTextRenderer::TOOLBAR)->translatable(),
                    Medias::make()->name('column_image')->label(__('Görsel'))->withoutVideoUrl()->withoutCaption()->max(1),
                    Input::make()->name('video')->label(__('YouTube videosu'))->maxLength(200)->placeholder('https://www.youtube.com/watch?v=')
                        ->note(__('Görselin yerine geçer. Video, ziyaretçi izin verene kadar yüklenmez.')),
                    Input::make()->name('link_label')->label(__('Düğme metni'))->maxLength(90)->translatable()
                        ->note(__('Boş bırakılırsa adres başlığa ve görsele bağlanır.')),
                    static::addressField(__('Adres')),
                    Select::make()->name('width')->label(__('Genişlik'))->default('')->options(Options::make([
                        Option::make('', __('Eşit')), ...array_map(fn (int|string $parts, string $label) => Option::make((string) $parts, __($label)), array_keys(self::WIDTHS), self::WIDTHS),
                    ])),
                ]),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [...static::sectionRules(), 'look' => ['nullable', 'in:dogal,kart,kutu'], 'box_color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i']];
    }

    public function render(): View
    {
        $look = in_array($this->input('look'), ['dogal', 'kart', 'kutu'], true) ? $this->input('look') : '';
        $columns = $this->repeater('columns')->map(fn ($item) => $item->renderData->block)
            ->map(fn ($column) => [
                'title' => trim((string) $column->translatedInput('title')),
                'html' => RichTextRenderer::render($column->translatedInput('text')),
                'picture' => Picture::for($column, 'column_image', [400, 640, 960, 1280], $look === '' ? 'default' : 'dogal')
                    // Kendi oranı eklenmeden önce seçilmiş görselin yalnızca 4:3 kırpması vardır.
                    ?? Picture::for($column, 'column_image', [400, 640, 960]),
                'video' => VideoUrl::id($column->input('video')),
                'link' => static::addressFor($column),
                'width' => isset(self::WIDTHS[$column->input('width')]) ? (int) $column->input('width') : null,
            ])
            ->map(fn (array $column) => $column + ['worded' => $column['title'] !== '' || $column['html']->toHtml() !== '' || ($column['link']['label'] ?? '') !== ''])
            ->filter(fn (array $column) => $column['worded'] || $column['picture'] || $column['video'])->values();

        // Metni yazılmamış dilde yalnız görsel kalmasın; yalnızca logolardan oluşan sütunlar ise görünür.
        if (! $this->pictorial()) {
            $columns = $columns->filter(fn (array $column) => $column['worded'] || $column['video'])->values();
        }

        return view('blocks.columns', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'columns' => $columns->all(),
            'look' => $look,
            'box' => $look === 'kutu' ? static::colors((string) $this->input('box_color')) : null,
            'consent' => app(Consent::class)->embed('youtube'),
            'centered' => (bool) $this->input('centered'),
            'middle' => (bool) $this->input('middle'),
        ]);
    }

    /** Bir sütunda hiçbir dilde metin yoksa görsel tek başına durmak için konmuştur. */
    private function pictorial(): bool
    {
        return $this->repeater('columns')->contains(fn ($item) => collect(['title', 'text', 'link_label'])
            ->every(fn (string $field) => trim(strip_tags(implode('', array_filter((array) ($item->renderData->block->content[$field] ?? []), is_string(...))))) === ''));
    }
}
