<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Radios;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Support\RichText as RichTextRenderer;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class TextImage extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return 'Metin ve görsel';
    }

    public static function getBlockIcon(): string
    {
        return 'image-text';
    }

    public static function getCrops(): array
    {
        return ['text_image' => ['default' => [
            ['name' => 'default', 'ratio' => 4 / 3, 'minValues' => ['width' => 800, 'height' => 600]],
        ]]];
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label('Başlık')->maxLength(120)->translatable(),
            Wysiwyg::make()->name('text')->label('Açıklama')->toolbarOptions(RichTextRenderer::TOOLBAR)->translatable(),
            Medias::make()->name('text_image')->label('Görsel')
                ->note('Alternatif metni ve görsel altı yazısını görselin yanındaki "Bilgileri düzenle" ile yazın.')
                ->withoutVideoUrl()->max(1),
            Radios::make()->name('side')->label('Görselin yeri')->inline()
                ->options(Options::make([Option::make('right', 'Sağda'), Option::make('left', 'Solda')]))
                ->default('right'),
        ]);
    }

    public function getValidationRules(): array
    {
        return ['side' => ['nullable', 'in:left,right']];
    }

    public function render(): View
    {
        return view('blocks.text-image', [
            'title' => $this->text('title'),
            'html' => RichTextRenderer::render($this->text('text')),
            'picture' => $this->picture('text_image'),
            'side' => $this->input('side') === 'left' ? 'left' : 'right',
        ]);
    }
}
