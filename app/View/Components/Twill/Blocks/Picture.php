<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

/** Tek görsel: kenardan kenara, içerik genişliğinde veya küçük; istenirse üzerinde yazı ve düğme. */
class Picture extends BlockComponent
{
    public const WIDTHS = ['tam' => 'Kenardan kenara', 'genis' => 'İçerik genişliği', 'orta' => 'Orta', 'kucuk' => 'Küçük'];

    public static function getBlockTitle(): string
    {
        return __('Görsel');
    }

    public static function getBlockIcon(): string
    {
        return 'image';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public static function getCrops(): array
    {
        return ['picture' => ['default' => [['name' => 'default', 'ratio' => 0]]]];
    }

    public function getForm(): Form
    {
        return Form::make([
            Medias::make()->name('picture')->label(__('Görsel'))->withoutVideoUrl()->max(1)
                ->note(__('Kenardan kenara görsel için en az 1920 piksel genişlik. Alternatif metni ve alt yazıyı "Bilgileri düzenle" ile yazın.')),
            Select::make()->name('width')->label(__('Genişlik'))->default('genis')
                ->options(Options::make(array_map(fn (string $id, string $label) => Option::make($id, __($label)), array_keys(self::WIDTHS), self::WIDTHS))),
            Input::make()->name('title')->label(__('Görselin üzerindeki başlık'))->maxLength(160)->translatable()
                ->note(__('Boş bırakılabilir. Yazı okunsun diye görsel biraz koyulaşır.')),
            Input::make()->name('text')->label(__('Görselin üzerindeki metin'))->type('textarea')->rows(3)->maxLength(600)->translatable(),
            Input::make()->name('link_label')->label(__('Düğme metni'))->maxLength(90)->translatable()
                ->note(__('Boş bırakılırsa görselin kendisi adrese gider.')),
            static::addressField(__('Adres')),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [...static::sectionRules(), 'width' => ['nullable', 'in:'.implode(',', array_keys(self::WIDTHS))]];
    }

    public function getTranslatableValidationRules(): array
    {
        return static::addressRules();
    }

    public function render(): View
    {
        $width = $this->input('width');

        return view('blocks.picture', [
            'section' => $this->section(),
            'picture' => $this->picture('picture', widths: [640, 1024, 1600, 2200]),
            'width' => isset(self::WIDTHS[$width]) ? $width : 'genis',
            'title' => $this->text('title'),
            'text' => $this->text('text'),
            'link' => static::addressFor($this->block),
            'heading' => $this->headingTag(),
        ]);
    }
}
