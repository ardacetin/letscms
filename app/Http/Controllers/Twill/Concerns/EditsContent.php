<?php

namespace App\Http\Controllers\Twill\Concerns;

use A17\Twill\Services\Forms\Fields\BlockEditor;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fieldset;
use A17\Twill\Services\Forms\Form;
use App\Enums\PanelArea;
use App\Panel\EditorBlocks;
use App\Support\Seo;

/** Sayfa ve haber formlarının ortak bölümleri ile önizlemesi. */
trait EditsContent
{
    use WorksInPanel;

    protected function panelArea(): PanelArea
    {
        return PanelArea::Content;
    }

    protected function setUpContent(string $singular, string $titleLabel): void
    {
        $this->modelTitle = $singular;
        // Yayındaki kaydın üstüne, siteyi değiştirmeyen taslak sürüm kaydedilebilir.
        $this->enableDraftRevisions = true;
        $this->enableDuplicate();
        $this->setTitleColumnLabel(__('Başlık'));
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
                ->label(__('Kapak görseli'))
                ->note($coverNote)
                ->fieldNote(__('En az 1200 piksel genişlik. Görsel bilgi taşıyorsa alternatif metin yazın.'))
                ->withoutVideoUrl()
                ->max(1),
        );

        $form->add(
            BlockEditor::make()
                ->blocks(app(EditorBlocks::class)->allowed()),
        );

        $form->addFieldset(
            Fieldset::make()->title(__('Arama motoru ve paylaşım'))->id('seo')->closed()->fields([
                Input::make()
                    ->name('seo_title')
                    ->label(__('SEO başlığı'))
                    ->maxLength(60)
                    ->note(__('Boş bırakılırsa başlık ve site adı kullanılır.'))
                    ->translatable(),
                Input::make()
                    ->name('seo_description')
                    ->label(__('SEO açıklaması'))
                    ->type('textarea')
                    ->rows(3)
                    ->maxLength(160)
                    ->note(__('Boş bırakılırsa özet kullanılır.'))
                    ->translatable(),
                Medias::make()
                    ->name('share')
                    ->label(__('Paylaşım görseli'))
                    ->note(__('Boş bırakılırsa kapak görseli, o da yoksa site ayarlarındaki görsel kullanılır.'))
                    ->withoutVideoUrl()
                    ->withoutCaption()
                    ->max(1),
                Checkbox::make()
                    ->name('noindex')
                    ->label(__('Arama motorlarında görünmesin'))
                    ->note(__('Sayfa yayında kalır; arama sonuçlarına ve site haritasına girmez.')),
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
