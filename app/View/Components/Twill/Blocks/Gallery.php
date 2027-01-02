<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Support\Picture;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

/** Fotoğraf galerisi. Fotoğrafa basınca büyük hâli açılır: tools/gallery. */
class Gallery extends BlockComponent
{
    private const LAYOUTS = ['oranli', 'esit', 'serit'];

    public static function getBlockTitle(): string
    {
        return __('Fotoğraf galerisi');
    }

    public static function getBlockIcon(): string
    {
        return 'media-grid';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public static function getCrops(): array
    {
        return ['gallery' => ['default' => [['name' => 'default', 'ratio' => 0]]]];
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable(),
            Medias::make()->name('gallery')->label(__('Fotoğraflar'))->withoutVideoUrl()->max(60)
                ->fieldNote(__('En fazla 60 fotoğraf, tercihen 1600 piksel ve üzeri. Alternatif metin fotoğrafı görmeyen ziyaretçiye okunur; her fotoğrafa yazın.')),
            Select::make()->name('layout')->label(__('Dizilim'))->default(self::LAYOUTS[0])->options(Options::make([
                Option::make('oranli', __('Oranını koruyan satırlar')),
                Option::make('esit', __('Eşit kareler')),
                Option::make('serit', __('Yana kayan şerit')),
            ])),
            Checkbox::make()->name('captions')->label(__('Açıklamaları fotoğrafların altında da göster'))
                ->note(__('Kapalıyken açıklama yalnızca fotoğraf büyütülünce görünür.')),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [...static::sectionRules(), 'layout' => ['nullable', Rule::in(self::LAYOUTS)]];
    }

    public function render(): View
    {
        $layout = $this->input('layout');

        return view('blocks.gallery', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'layout' => in_array($layout, self::LAYOUTS, true) ? $layout : self::LAYOUTS[0],
            'captions' => (bool) $this->input('captions'),
            'pictures' => Picture::all($this->block, 'gallery', [480, 960, 1920]),
        ]);
    }
}
