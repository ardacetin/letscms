<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form as PanelForm;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Models\Form as FormModel;
use App\Newsletter\Newsletter;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

/** Formlar bölümünde hazırlanan bir formu sayfanın herhangi bir yerine koyar. */
class Form extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Form');
    }

    public function getForm(): PanelForm
    {
        return PanelForm::make([
            Select::make()->name('form')->label(__('Form'))->placeholder(__('Seçin'))
                ->note(__('Formlar bölümünde hazırlanır. Yayında olmayan form sitede görünmez; aynı form bir sayfada bir kez gösterilir.'))
                // Bloklar kurulumda, tablolar oluşmadan önce de tanıtılır.
                ->options(fn () => Options::make(FormModel::query()->orderBy('id')->get()
                    ->map(fn (FormModel $form) => Option::make($form->id, $form->title.($form->published ? '' : __(' (yayında değil)'))))->all())),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [...static::sectionRules(), 'form' => ['nullable', Rule::exists('forms', 'id')->whereNull('deleted_at')]];
    }

    public function render(): View
    {
        return view('blocks.form', [
            'section' => $this->section(),
            'form' => FormModel::query()->where('published', true)->find((int) $this->block->input('form')),
            'preview' => Newsletter::isPreview(),
        ]);
    }
}
