<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleFiles;
use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use App\Entries\EntryForm;
use App\Entries\Types;
use App\Enums\EntryFieldType;
use App\Models\Entry;
use App\Models\Type;
use App\Repositories\Concerns\CopiesContent;
use App\Repositories\Concerns\ForgetsSearchText;
use App\Repositories\Concerns\TracksBulkEdits;
use Illuminate\Support\Arr;

class EntryRepository extends ModuleRepository
{
    use CopiesContent;
    use ForgetsSearchText;
    use HandleBlocks;
    use HandleFiles;
    use HandleJsonRepeaters;
    use HandleMedias;
    use HandleRevisions;
    use HandleSlugs;
    use HandleTranslations;
    use TracksBulkEdits;

    /** Tekrarlanan gruplar türe göre değişir; aşağıda elle işlenir. */
    protected $jsonRepeaters = [];

    public function __construct(Entry $model, private readonly Types $types, private readonly EntryForm $form)
    {
        $this->model = $model;
    }

    /** Türü istek değil kayıt belirler; sürüm kaydına da girer. */
    public function update(int|string $id, array $fields): TwillModelContract
    {
        return parent::update($id, ['type_id' => $this->model->newQuery()->whereKey($id)->value('type_id')] + $fields);
    }

    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        $fields['type_id'] = (int) ($fields['type_id'] ?? $object->type_id ?? $this->model->newQuery()->withTrashed()->whereKey($object->getKey())->value('type_id'));
        $type = $this->types->find($fields['type_id']);
        // Panel, boşaltılan alanı hiç göndermeyebilir; tam kayıtta gelmeyen değer boş sayılır.
        $full = isset($fields['cmsSaveType']);
        $data = (array) $object->data;
        $own = $type?->definition()->values() ?? [];

        foreach ($own as $name => $field) {
            $sent = $field->type === EntryFieldType::Group ? ($fields['repeaters'][$name] ?? $fields[$name] ?? null) : ($fields[$name] ?? null);

            if ($sent !== null || $full || array_key_exists($name, $fields)) {
                $data[$name] = $this->form->normalize($field, $sent);
            }
        }

        // Türden çıkarılan alanın değeri durur; alan geri eklenirse yazılanlar kaybolmuş olmaz.
        $fields['data'] = array_filter($data, fn (mixed $value) => $value !== null);

        unset($fields['terms']);

        if (array_key_exists('term_ids', $fields) || $full) {
            $fields['terms'] = array_values(array_unique(array_map(intval(...), (array) ($fields['term_ids'] ?? []))));
        }

        return parent::prepareFieldsBeforeSave($object, Arr::except($fields, ['term_ids', ...array_keys($own)]));
    }

    /** Twill, ara satırın numarasını da kopyalayıp hata verir ve iki dildeki aynı belgeyi teke indirir. */
    public function afterDuplicateHandleFiles(TwillModelContract $object, TwillModelContract $newObject): void
    {
        foreach ($object->files as $file) {
            $newObject->files()->attach($file->id, ['role' => $file->pivot->role, 'locale' => $file->pivot->locale]);
        }
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = Arr::except(parent::getFormFields($object), ['data']);
        /** @var ?Type $type */
        $type = $object->type;
        $fields['term_ids'] = array_values(array_intersect((array) $object->terms, array_keys($type === null ? [] : $this->types->termChoices($type->id))));

        foreach ($type?->definition()->values() ?? [] as $name => $field) {
            $value = $this->form->normalize($field, $object->data[$name] ?? null);

            if ($field->type->isTranslatable()) {
                $fields['translations'][$name] = $value ?? [];
            } elseif ($field->type === EntryFieldType::Group) {
                $fields = $value === null ? $fields : $this->getJsonRepeater($fields, $name, $value);
            } elseif ($field->type === EntryFieldType::Relation) {
                $fields[$name] = array_values(array_intersect($value ?? [], array_keys($this->types->choices($field->related()))));
            } else {
                $fields[$name] = $value;
            }
        }

        return $fields;
    }
}
