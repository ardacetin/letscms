<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\Form;
use App\Support\RichText as RichTextRenderer;
use App\Support\RichTextTable;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class Table extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Tablo');
    }

    public static function getBlockIcon(): string
    {
        return 'b-table';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Tablonun adı'))->maxLength(120)->translatable()
                ->note(__('Başlık olarak görünür ve ekran okuyucuya tablonun ne olduğunu söyler.')),
            Wysiwyg::make()->name('table')->label(__('Tablo'))->toolbarOptions(RichTextRenderer::TABLE_TOOLBAR)->translatable()
                ->note(__('Araç çubuğundaki tablo düğmesiyle ekleyin veya Excel, Word ya da Google E-Tablolar dosyasından kopyalayıp yapıştırın. Satır ve sütun düğmeleri tablonun içine tıklayınca çıkar.')),
            Checkbox::make()->name('column_headers')->label(__('İlk satır sütun başlığıdır'))->default(true),
            Checkbox::make()->name('row_headers')->label(__('İlk sütun satır başlığıdır')),
            Input::make()->name('note')->label(__('Tablonun altındaki not'))->maxLength(300)->translatable(),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return static::sectionRules();
    }

    public function render(): View
    {
        return view('blocks.table', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'table' => RichTextTable::render(
                $this->text('table'),
                $this->text('title'),
                columnHeaders: (bool) ($this->input('column_headers') ?? true),
                rowHeaders: (bool) $this->input('row_headers'),
            ),
            'note' => $this->text('note'),
        ]);
    }
}
