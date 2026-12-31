<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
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
        ]);
    }

    public function render(): View
    {
        return view('blocks.rich-text', ['html' => RichTextRenderer::render($this->text('text'))]);
    }
}
