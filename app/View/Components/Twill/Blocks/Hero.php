<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Form;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class Hero extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return 'Açılış alanı';
    }

    public static function getBlockIcon(): string
    {
        return 'image-text';
    }

    public static function getCrops(): array
    {
        return ['hero_image' => ['default' => [
            ['name' => 'default', 'ratio' => 5 / 4, 'minValues' => ['width' => 1000, 'height' => 800]],
        ]]];
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label('Başlık')->maxLength(120)->translatable()
                ->note('Boş bırakılan dilde bu blok görünmez.'),
            Input::make()->name('text')->label('Kısa metin')->type('textarea')->rows(3)->maxLength(300)->translatable(),
            Medias::make()->name('hero_image')->label('Görsel')->withoutVideoUrl()->withoutCaption()->max(1),
            ...static::linkFields('Buton metni'),
        ]);
    }

    public function getValidationRules(): array
    {
        return static::linkRules();
    }

    public function getTranslatableValidationRules(): array
    {
        return ['title' => ['nullable', 'string', 'max:120'], 'text' => ['nullable', 'string', 'max:300']];
    }

    public function render(): View
    {
        return view('blocks.hero');
    }
}
