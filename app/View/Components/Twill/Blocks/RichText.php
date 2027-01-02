<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Support\RichText as RichTextRenderer;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class RichText extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Zengin metin');
    }

    public function getForm(): Form
    {
        return Form::make([
            Wysiwyg::make()->name('text')->label(__('Metin'))->toolbarOptions(RichTextRenderer::TOOLBAR)->translatable(),
            Select::make()->name('measure')->label(__('Metnin yerleşimi'))->default('')->options(Options::make([
                Option::make('', __('Okuma genişliği')), Option::make('genis', __('İçerik genişliği')), Option::make('orta', __('Ortalı'))])),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [...static::sectionRules(), 'measure' => ['nullable', 'in:genis,orta']];
    }

    public function render(): View
    {
        return view('blocks.rich-text', [
            'section' => $this->section(),
            'html' => RichTextRenderer::render($this->text('text')),
            'measure' => (string) $this->input('measure'),
        ]);
    }
}
