<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use App\Support\Picture;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

/** Tek alıntı büyük basılır; birden çoğu yan yana dizilir. */
class Quote extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Alıntı');
    }

    public static function getBlockIcon(): string
    {
        return 'b-quote';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public static function getCrops(): array
    {
        return ['person_image' => ['default' => [['name' => 'default', 'ratio' => 1, 'minValues' => ['width' => 240, 'height' => 240]]]]];
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable()
                ->note(__('Boş bırakılabilir. Tek alıntı büyük görünür, birden çoğu yan yana dizilir.')),
            InlineRepeater::make()->name('quotes')->label(__('Alıntı'))->triggerText(__('Alıntı ekle'))
                ->titleField('name')->hideTitlePrefix()->max(6)
                ->fields([
                    Input::make()->name('text')->label(__('Söz'))->type('textarea')->rows(3)->maxLength(500)->translatable()
                        ->note(__('Tırnak işareti yazmayın, dile göre kendiliğinden eklenir.')),
                    Input::make()->name('name')->label(__('Kişi veya kurum'))->maxLength(90),
                    Input::make()->name('role')->label(__('Görevi'))->maxLength(120)->translatable(),
                    Medias::make()->name('person_image')->label(__('Fotoğraf'))->withoutVideoUrl()->withoutCaption()->max(1),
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
        return view('blocks.quote', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'quotes' => $this->repeater('quotes')->map(fn ($item) => $item->renderData->block)
                ->map(fn ($quote) => [
                    'text' => trim((string) $quote->translatedInput('text')),
                    'name' => trim((string) $quote->input('name')),
                    'role' => trim((string) $quote->translatedInput('role')),
                    'picture' => Picture::for($quote, 'person_image', [96, 192, 288]),
                ])
                ->filter(fn (array $quote) => $quote['text'] !== '')->values()->all(),
        ]);
    }
}
