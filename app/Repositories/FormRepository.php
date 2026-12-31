<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Form;
use App\Settings\Sections\General;
use Illuminate\Support\Arr;

class FormRepository extends ModuleRepository
{
    use HandleJsonRepeaters;
    use HandleRevisions;

    protected $jsonRepeaters = ['fields'];

    public function __construct(Form $model)
    {
        $this->model = $model;
    }

    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        // Son alan da silindiğinde panel "fields" anahtarını göndermez.
        $fields['repeaters']['fields'] = array_values($fields['repeaters']['fields'] ?? []);

        if ($texts = Arr::only($fields, Form::TEXTS)) {
            $fields['texts'] = [...($object->texts ?? []), ...$texts];
        }

        return parent::prepareFieldsBeforeSave($object, Arr::except($fields, Form::TEXTS));
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);

        foreach (Form::TEXTS as $name) {
            $fields['translations'][$name] = $object->texts[$name] ?? [];
        }

        return $fields;
    }

    /** İletişim sayfasının ilk formu. */
    public function createContactForm(string $recipient = ''): Form
    {
        $copy = fn (string $key) => collect(General::languages())->map(fn (string $name, string $locale) => trans("site.contact.$key", [], $locale))->all();

        return $this->create([
            'title' => 'İletişim formu',
            'published' => true,
            'recipients' => $recipient,
            'repeaters' => ['fields' => [
                ['id' => 1, 'type' => 'ad', 'label' => $copy('name'), 'required' => true],
                ['id' => 2, 'type' => 'eposta', 'label' => $copy('email'), 'required' => true],
                ['id' => 3, 'type' => 'uzun-metin', 'label' => $copy('message'), 'required' => true],
            ]],
        ]);
    }
}
