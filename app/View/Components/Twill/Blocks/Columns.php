<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use App\Support\Picture;
use App\Support\RichText as RichTextRenderer;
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

    public static function getCrops(): array
    {
        return ['column_image' => ['default' => [['name' => 'default', 'ratio' => 4 / 3, 'minValues' => ['width' => 640, 'height' => 480]]]]];
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable()
                ->note(__('Aşağıya en fazla dört sütun ekleyin. Telefonda alt alta dizilir.')),
            InlineRepeater::make()->name('columns')->label(__('Sütun'))->triggerText(__('Sütun ekle'))
                ->titleField('title')->hideTitlePrefix()->max(4)
                ->fields([
                    Input::make()->name('title')->label(__('Sütun başlığı'))->maxLength(90)->translatable(),
                    Wysiwyg::make()->name('text')->label(__('Metin'))->toolbarOptions(RichTextRenderer::TOOLBAR)->translatable(),
                    Medias::make()->name('column_image')->label(__('Görsel'))->withoutVideoUrl()->withoutCaption()->max(1),
                ]),
        ]);
    }

    public function render(): View
    {
        return view('blocks.columns', [
            'title' => $this->text('title'),
            'columns' => $this->repeater('columns')->map(fn ($item) => $item->renderData->block)
                ->map(fn ($column) => [
                    'title' => trim((string) $column->translatedInput('title')),
                    'html' => RichTextRenderer::render($column->translatedInput('text')),
                    'picture' => Picture::for($column, 'column_image', [400, 640, 960]),
                ])
                // Metni yazılmamış dilde yalnız görsel kalmasın.
                ->filter(fn (array $column) => $column['title'] !== '' || $column['html']->toHtml() !== '')
                ->values()->all(),
        ]);
    }
}
