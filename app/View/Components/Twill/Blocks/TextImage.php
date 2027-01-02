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
use App\Support\VideoUrl;
use App\Tools\Consent;
use App\View\Components\Twill\BlockComponent;
use Closure;
use Illuminate\Contracts\View\View;

class TextImage extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Metin ve görsel');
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
            Input::make()->name('title')->label(__('Başlık'))->maxLength(120)->translatable(),
            Wysiwyg::make()->name('text')->label(__('Açıklama'))->toolbarOptions(RichTextRenderer::TOOLBAR)->translatable(),
            Medias::make()->name('text_image')->label(__('Görsel'))
                ->note(__('Alternatif metni ve görsel altı yazısını görselin yanındaki "Bilgileri düzenle" ile yazın.'))
                ->withoutVideoUrl()->max(1),
            Input::make()->name('video')->label(__('YouTube videosu'))->maxLength(200)->placeholder('https://www.youtube.com/watch?v=')
                ->note(__('Boş bırakılabilir. Video, ziyaretçi izin verene kadar yüklenmez; yukarıdaki görsel önizleme olarak görünür. Entegrasyonlar bölümünde YouTube kapalıysa yalnızca bağlantı çıkar.')),
            Radios::make()->name('side')->label(__('Görselin yeri'))->inline()
                ->options(Options::make([Option::make('right', __('Sağda')), Option::make('left', __('Solda'))]))
                ->default('right'),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [
            ...static::sectionRules(),
            'side' => ['nullable', 'in:left,right'],
            'video' => ['nullable', 'string', fn (string $attribute, mixed $value, Closure $fail) => VideoUrl::id($value) ?? $fail(__('YouTube video sayfasının adresini yapıştırın.'))],
        ];
    }

    public function render(): View
    {
        return view('blocks.text-image', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'html' => RichTextRenderer::render($this->text('text')),
            'picture' => $this->picture('text_image'),
            'video' => VideoUrl::id($this->input('video')),
            'consent' => app(Consent::class)->embed('youtube'),
            'side' => $this->input('side') === 'left' ? 'left' : 'right',
        ]);
    }
}
