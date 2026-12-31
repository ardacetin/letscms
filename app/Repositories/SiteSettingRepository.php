<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\SiteSetting;
use Illuminate\Support\Arr;

class SiteSettingRepository extends ModuleRepository
{
    use HandleMedias;

    public function __construct(SiteSetting $model)
    {
        $this->model = $model;
    }

    /**
     * Dile göre yazılan kısa metinler tek JSON sütununda durur. Formda yer almayan
     * (seçili üst menü ve alt bilginin kullanmadığı) metinler olduğu gibi korunur.
     */
    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        $sent = Arr::only($fields, SiteSetting::TEXTS);

        if ($sent !== []) {
            $fields['texts'] = [...($object->texts ?? []), ...$sent];
        }

        return parent::prepareFieldsBeforeSave($object, Arr::except($fields, SiteSetting::TEXTS));
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);

        foreach (SiteSetting::TEXTS as $name) {
            $fields['translations'][$name] = $object->texts[$name] ?? [];
        }

        return $fields;
    }
}
