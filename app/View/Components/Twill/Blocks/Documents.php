<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use App\Support\Document;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class Documents extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Belgeler');
    }

    public static function getBlockIcon(): string
    {
        return 'b-document';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable(),
            InlineRepeater::make()->name('documents')->label(__('Belge'))->triggerText(__('Belge ekle'))
                ->titleField('title')->hideTitlePrefix()->max(60)
                ->fields([
                    Input::make()->name('title')->label(__('Belgenin adı'))->maxLength(160)->translatable()
                        ->note(__('Boş bırakılan dilde belge listelenmez.')),
                    static::documentField('document', __('Dosya')),
                    Input::make()->name('text')->label(__('Açıklama'))->type('textarea')->rows(2)->maxLength(240)->translatable(),
                ]),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return static::sectionRules();
    }

    /** @return list<array{title: string, text: string, file: array}> */
    private function documents(): array
    {
        return $this->repeater('documents')->map(fn ($item) => $item->renderData->block)
            ->map(fn ($item) => [
                'title' => trim((string) $item->translatedInput('title')),
                'text' => trim((string) $item->translatedInput('text')),
                'file' => Document::for($item, 'document'),
            ])
            ->filter(fn (array $item) => $item['title'] !== '' && $item['file'] !== null)
            ->values()->all();
    }

    public function render(): View
    {
        return view('blocks.documents', ['section' => $this->section(), 'title' => $this->text('title'), 'documents' => $this->documents()]);
    }
}
