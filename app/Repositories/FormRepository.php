<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\ModuleRepository;
use App\Forms\Templates;
use App\Http\Controllers\Twill\FormController;
use App\Models\Form;
use App\Repositories\Concerns\TracksBulkEdits;
use App\Site\Languages;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class FormRepository extends ModuleRepository
{
    use HandleJsonRepeaters;
    use HandleRevisions;
    use TracksBulkEdits;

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

        // Panel, boşaltılan alanı hiç göndermeyebilir; tam kayıtta gelmeyen seçenek boş sayılır.
        if ($options = Arr::only($fields, Form::OPTIONS) + (isset($fields['cmsSaveType']) ? array_fill_keys(Form::OPTIONS, null) : [])) {
            $fields['options'] = array_filter([...($object->options ?? []), ...$options], filled(...));
        }

        return parent::prepareFieldsBeforeSave($object, Arr::except($fields, [...Form::TEXTS, ...Form::OPTIONS]));
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);

        foreach (Form::TEXTS as $name) {
            $fields['translations'][$name] = $object->texts[$name] ?? [];
        }

        $options = collect(FormController::groups())->flatten()->keyBy('name');

        foreach (Form::OPTIONS as $name) {
            $fields[$name] = $options[$name]->known($object->option($name));
        }

        return $fields;
    }

    /** Hazır şablon, ilk sürüm kaydına da girsin diye kayıttan önce alanlara dönüşür. */
    public function create(array $fields): TwillModelContract
    {
        if (isset($fields['template'])) {
            $fields['repeaters']['fields'] = Templates::fields($fields['template']);
            $fields += Templates::texts($fields['template']);
        }

        return parent::create(Arr::except($fields, 'template'));
    }

    /** Kopya yayına kendiliğinden girmez ve sayacı sıfırdan başlar. */
    public function afterDuplicate(TwillModelContract $old, TwillModelContract $new): void
    {
        $new->forceFill(['published' => false, 'submissions' => 0, 'title' => Str::limit($old->title, 100, '').' '.__('(kopya)')])->save();

        parent::afterDuplicate($old, $new);
    }

    /** İletişim sayfasının ilk formu. */
    public function createContactForm(string $recipient = ''): Form
    {
        $copy = fn (string $key) => Languages::copy("site.contact.$key");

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
