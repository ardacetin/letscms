<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class Buttons extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Düğmeler');
    }

    public static function getBlockIcon(): string
    {
        return 'b-link';
    }

    public function getForm(): Form
    {
        return Form::make([
            InlineRepeater::make()->name('buttons')->label(__('Düğme'))->triggerText(__('Düğme ekle'))
                ->titleField('link_label')->hideTitlePrefix()->max(12)
                ->fields([
                    Input::make()->name('link_label')->label(__('Düğme metni'))->maxLength(90)->translatable(),
                    static::addressField(__('Adres')),
                ]),
            Select::make()->name('align')->label(__('Yerleşim'))->default('')
                ->options(Options::make([Option::make('', __('Satır başında')), Option::make('orta', __('Ortalı'))])),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [...static::sectionRules(), 'align' => ['nullable', 'in:orta']];
    }

    public function render(): View
    {
        return view('blocks.buttons', [
            'section' => $this->section(),
            'centered' => $this->input('align') === 'orta',
            'buttons' => $this->repeater('buttons')->map(fn ($item) => static::addressFor($item->renderData->block))
                ->filter(fn (?array $link) => $link !== null && $link['label'] !== '')->values()->all(),
        ]);
    }
}
