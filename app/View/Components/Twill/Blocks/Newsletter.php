<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use App\Design\SiteDesign;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class Newsletter extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Bülten kaydı');
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Başlık'))->maxLength(120)->translatable()
                ->note(__('Boşsa "Bülten" yazılır. Servis, Entegrasyonlar > Bağlı servisler bölümünden seçilir; seçilmediyse blok sitede görünmez.')),
            Input::make()->name('text')->label(__('Açıklama'))->type('textarea')->rows(3)->maxLength(300)->translatable(),
        ]);
    }

    public function render(): View
    {
        return view('blocks.newsletter', [
            'title' => $this->text('title') ?: __('site.newsletter.title'),
            'text' => $this->text('text'),
            'newsletter' => app(SiteDesign::class)->service('newsletter'),
            'id' => 'bulten-blok-'.((int) $this->block->position),
        ]);
    }
}
