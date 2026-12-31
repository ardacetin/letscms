<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class CallToAction extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Çağrı alanı');
    }

    public static function getBlockIcon(): string
    {
        return 'b-button';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Başlık'))->maxLength(120)->translatable()
                ->note(__('Boş bırakılan dilde bu blok görünmez.')),
            Input::make()->name('text')->label(__('Metin'))->type('textarea')->rows(3)->maxLength(300)->translatable(),
            ...static::linkFields(__('Buton metni')),
        ]);
    }

    public function getValidationRules(): array
    {
        return static::linkRules();
    }

    public function render(): View
    {
        return view('blocks.call-to-action', [
            'title' => $this->text('title'),
            'text' => $this->text('text'),
            'link' => $this->link(),
        ]);
    }
}
