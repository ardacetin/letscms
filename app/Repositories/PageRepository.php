<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\Form;
use App\Models\Page;
use App\Repositories\Concerns\CopiesContent;
use App\Repositories\Concerns\ForgetsSearchText;
use App\Repositories\Concerns\TracksBulkEdits;

class PageRepository extends ModuleRepository
{
    use CopiesContent;
    use ForgetsSearchText;
    use HandleBlocks;
    use HandleMedias;
    use HandleRevisions;
    use HandleSlugs;
    use HandleTranslations;
    use TracksBulkEdits;

    public function __construct(Page $model)
    {
        $this->model = $model;
    }

    /** Üst sayfa formda kendi adıyla durur (PageRequest). */
    public function getFormFields(TwillModelContract $object): array
    {
        return ['ust_sayfa' => $object->parent_id] + $this->known(parent::getFormFields($object));
    }

    /** Silinen form veya kapatılan kart görünümü seçili kalırsa sayfanın bütün kayıtları reddedilirdi. */
    public function known(array $fields): array
    {
        if (filled($fields['form_id'] ?? null) && ! Form::query()->whereKey($fields['form_id'])->exists()) {
            $fields['form_id'] = null;
        }

        if (filled($fields['card_design'] ?? null) && ! in_array($fields['card_design'], app(SiteDesign::class)->allowed(Family::Card), true)) {
            $fields['card_design'] = SiteDesign::SITE_DEFAULT;
        }

        return $fields;
    }
}
