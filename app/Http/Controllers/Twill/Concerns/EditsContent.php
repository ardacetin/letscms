<?php

namespace App\Http\Controllers\Twill\Concerns;

use A17\Twill\Services\Forms\Fields\BlockEditor;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fieldset;
use A17\Twill\Services\Forms\Form;
use App\Support\Seo;

/** Sayfa ve haber formlarının ortak bölümleri ile önizlemesi. */
trait EditsContent
{
    protected function setUpContent(string $singular, string $titleLabel): void
    {
        $this->modelTitle = $singular;
        $this->setTitleColumnLabel('Başlık');
        $this->setTitleFormLabel($titleLabel);
        $this->setSearchColumns(['title']);
        // Sitede varsayılan dilin adresinde dil ön eki yoktur.
        $this->withoutLanguageInPermalink();
        $this->eagerLoadListingRelations(['translations', 'slugs', 'medias']);
    }

    protected function contentForm(Form $form, array $details, string $coverNote): Form
    {
        foreach ($details as $field) {
            $form->add($field);
        }

        $form->add(
            Medias::make()
                ->name('cover')
                ->label('Kapak görseli')
                ->note($coverNote)
                ->fieldNote('En az 1200 piksel genişlik. Görsel bilgi taşıyorsa alternatif metin yazın.')
                ->withoutVideoUrl()
                ->max(1),
        );

        $form->add(
            BlockEditor::make()
                ->blocks([
                    'app-hero', 'app-richtext', 'app-textimage',
                    'app-servicecards', 'app-latestnews', 'app-calltoaction',
                ]),
        );

        $form->addFieldset(
            Fieldset::make()->title('Arama motoru ve paylaşım')->id('seo')->closed()->fields([
                Input::make()
                    ->name('seo_title')
                    ->label('SEO başlığı')
                    ->maxLength(60)
                    ->note('Boş bırakılırsa başlık ve site adı kullanılır.')
                    ->translatable(),
                Input::make()
                    ->name('seo_description')
                    ->label('SEO açıklaması')
                    ->type('textarea')
                    ->rows(3)
                    ->maxLength(160)
                    ->note('Boş bırakılırsa özet kullanılır.')
                    ->translatable(),
                Medias::make()
                    ->name('share')
                    ->label('Paylaşım görseli')
                    ->note('Boş bırakılırsa kapak görseli, o da yoksa site ayarlarındaki görsel kullanılır.')
                    ->withoutVideoUrl()
                    ->withoutCaption()
                    ->max(1),
            ]),
        );

        return $form;
    }

    /** Önizleme, sitenin kendi görünümünü kaydedilmemiş veriyle kullanır. */
    protected function previewData($item): array
    {
        return [
            'preview' => true,
            'seo' => Seo::forItem($item, null, []),
            'alternates' => [],
        ];
    }
}
