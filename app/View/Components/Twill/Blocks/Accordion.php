<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use App\Support\RichText as RichTextRenderer;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

/** Tarayıcının <details> öğesiyle açılır; betik gerekmez, sayfa içi arama kapalı metni de bulur. */
class Accordion extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Akordeon');
    }

    public static function getBlockIcon(): string
    {
        return 'b-accordion';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable()
                ->note(__('Ör. "Sık sorulan sorular"')),
            InlineRepeater::make()->name('rows')->label(__('Satır'))->triggerText(__('Satır ekle'))
                ->titleField('title')->hideTitlePrefix()->max(40)
                ->fields([
                    Input::make()->name('title')->label(__('Soru veya başlık'))->maxLength(200)->translatable(),
                    Wysiwyg::make()->name('text')->label(__('Açılınca görünen metin'))->toolbarOptions(RichTextRenderer::TOOLBAR)->translatable(),
                ]),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return static::sectionRules();
    }

    public function render(): View
    {
        return view('blocks.accordion', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'rows' => $this->repeater('rows')->map(fn ($item) => $item->renderData->block)
                ->map(fn ($row) => [
                    'title' => trim((string) $row->translatedInput('title')),
                    'html' => RichTextRenderer::render($row->translatedInput('text')),
                ])
                ->filter(fn (array $row) => $row['title'] !== '' && $row['html']->toHtml() !== '')->values()->all(),
        ]);
    }
}
