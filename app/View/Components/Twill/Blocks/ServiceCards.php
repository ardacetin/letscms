<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Radios;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Support\Picture;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;

class ServiceCards extends BlockComponent
{
    public static function getBlockTitle(): string
    {
        return __('Hizmet kartları');
    }

    public static function getBlockIcon(): string
    {
        return 'flex-grid';
    }

    public static function getCrops(): array
    {
        return ['card_image' => ['default' => [
            ['name' => 'default', 'ratio' => 4 / 3, 'minValues' => ['width' => 600, 'height' => 450]],
        ]]];
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable(),
            Radios::make()->name('layout')->label(__('Yerleşim'))->inline()
                ->options(Options::make([Option::make('grid', __('Kart ızgarası')), Option::make('list', __('Satır listesi'))]))
                ->default('grid'),
            InlineRepeater::make()->name('cards')->label(__('Hizmet'))->triggerText(__('Hizmet ekle'))
                ->titleField('title')->hideTitlePrefix()->max(12)
                ->fields([
                    Input::make()->name('title')->label(__('Başlık'))->maxLength(80)->translatable(),
                    Input::make()->name('text')->label(__('Açıklama'))->type('textarea')->rows(3)->maxLength(240)->translatable(),
                    Medias::make()->name('card_image')->label(__('Görsel'))->withoutVideoUrl()->withoutCaption()->max(1),
                    ...static::linkFields(),
                ]),
        ]);
    }

    public function getValidationRules(): array
    {
        return ['layout' => ['nullable', 'in:grid,list']];
    }

    /** @return list<array{title: string, text: string, picture: ?array, link: ?array}> */
    private function cards(): array
    {
        return $this->repeater('cards')->map(fn ($card) => $card->renderData->block)
            ->map(fn ($card) => [
                'title' => trim((string) $card->translatedInput('title')),
                'text' => trim((string) $card->translatedInput('text')),
                'picture' => Picture::for($card, 'card_image', [400, 640, 960]),
                'link' => static::linkFor($card),
            ])
            ->filter(fn (array $card) => $card['title'] !== '')
            ->values()->all();
    }

    public function render(): View
    {
        return view('blocks.service-cards', [
            'title' => $this->text('title'),
            'cards' => $this->cards(),
            'layout' => $this->input('layout') === 'list' ? 'list' : 'grid',
        ]);
    }
}
