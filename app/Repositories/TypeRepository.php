<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\ModuleRepository;
use App\Entries\Starters;
use App\Entries\Types;
use App\Models\Type;
use App\Repositories\Concerns\TracksBulkEdits;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class TypeRepository extends ModuleRepository
{
    use HandleJsonRepeaters;
    use HandleRevisions;
    use TracksBulkEdits;

    protected $jsonRepeaters = ['fields'];

    public function __construct(Type $model)
    {
        $this->model = $model;
    }

    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        $full = isset($fields['cmsSaveType']);

        // Son alan da silindiğinde panel "fields" anahtarını göndermez.
        if ($full || isset($fields['repeaters']['fields'])) {
            $fields['repeaters']['fields'] = array_values($fields['repeaters']['fields'] ?? []);
        }

        if ($texts = Arr::only($fields, Type::TEXTS)) {
            $fields['texts'] = [...($object->texts ?? []), ...$texts];
        }

        if (isset($fields['texts'])) {
            $fields['texts']['base'] = self::bases((array) ($fields['texts']['base'] ?? []), (array) ($fields['texts']['heading'] ?? []), (string) ($fields['title'] ?? $object->title));
        }

        if ($options = Arr::only($fields, Type::OPTIONS) + ($full ? array_fill_keys(Type::OPTIONS, null) : [])) {
            // İşareti kaldırılan seçenek gönderilmez; varsayılanı açık olsa da kapalı saklanır.
            $fields['options'] = array_filter([...($object->options ?? []), ...Arr::map($options, fn (mixed $value, string $name) => is_bool(Type::DEFAULTS[$name] ?? null) ? (bool) $value : $value)], filled(...));
        }

        return parent::prepareFieldsBeforeSave($object, Arr::except($fields, [...Type::TEXTS, ...Type::OPTIONS]));
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);

        foreach (Type::TEXTS as $name) {
            $fields['translations'][$name] = $object->texts[$name] ?? [];
        }

        foreach (Type::OPTIONS as $name) {
            $fields[$name] = $object->option($name);
        }

        return $fields;
    }

    /** Hazır şablon, ilk sürüm kaydına da girsin diye kayıttan önce alanlara dönüşür. */
    public function create(array $fields): TwillModelContract
    {
        $starter = $fields['starter'] ?? 'bos';
        $fields['repeaters']['fields'] ??= Starters::fields($starter);
        $fields += Starters::options($starter);
        $fields['texts'] ??= ['heading' => [config('site.default_locale') => $fields['title']]];

        return parent::create(Arr::except($fields, 'starter'));
    }

    /** Türün kayıtları silinmez; tür çöpten geri alınınca yeniden açılır. */
    public function afterDelete(TwillModelContract $object): void
    {
        parent::afterDelete($object);
        app(Types::class)->forget();
    }

    /** Boş bırakılan adres başlıktan üretilir. @return array<string, string> */
    public static function bases(array $bases, array $headings, string $title): array
    {
        $default = config('site.default_locale');
        $made = array_filter(array_map(fn (mixed $base) => Str::slug((string) $base), $bases));
        $made += [$default => Str::slug((string) (($headings[$default] ?? '') ?: $title))];

        foreach (array_filter($headings) as $locale => $heading) {
            $made += [$locale => Str::slug((string) $heading)];
        }

        return array_filter($made);
    }
}
