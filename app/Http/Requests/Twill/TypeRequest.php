<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Entries\Starters;
use App\Entries\Types;
use App\Enums\EntryFieldType as Kind;
use App\Http\Controllers\Twill\TypeController;
use App\Models\Type;
use App\Repositories\TypeRepository;
use Closure;
use Illuminate\Validation\Rule;

class TypeRequest extends Request
{
    public function rulesForCreate(): array
    {
        return ['title' => ['required', 'string', 'max:120', $this->freeBase(true)], 'starter' => ['nullable', Rule::in(array_keys(Starters::NAMES))]];
    }

    public function rulesForUpdate(): array
    {
        $rules = ['title' => ['required', 'string', 'max:120']];

        foreach (array_merge(...array_values(TypeController::groups())) as $field) {
            $rules += $field->validation();
        }

        // Boş bırakılan adres de başlıktan üretilir; kural her durumda çalışsın diye ada bağlıdır.
        $rules['title'][] = $this->freeBase((bool) $this->input('archive'));
        $rules['repeaters.fields'] = ['nullable', 'array', 'max:'.Type::MAX_FIELDS];
        $default = config('site.default_locale');
        $rows = array_values((array) $this->input('repeaters.fields'));
        $group = false;

        foreach ($rows as $index => $row) {
            $path = "repeaters.fields.$index";

            foreach (TypeController::fieldFields() as $field) {
                $rules += $field->validation("$path.");
            }

            $type = Kind::tryFrom((string) ($row['type'] ?? ''));
            $child = $type?->fitsInGroup() && filter_var($row['child'] ?? false, FILTER_VALIDATE_BOOL);
            $rules["$path.type"] = ['required', Rule::enum(Kind::class)];
            $rules["$path.label.$default"][] = 'required';

            if ($type === Kind::Select || $type === Kind::Choices) {
                $rules["$path.choices.$default"][] = 'required';
            }

            if ($type === Kind::Relation) {
                $rules["$path.related"] = ['required', Rule::in(app(Types::class)->all()->keys()->all())];
            }

            if ($child && ! $group) {
                $rules["$path.child"][] = $this->fails('Bu alanın üstünde bir "Tekrarlanan alan grubu" yok. Grubu yukarı taşıyın veya işareti kaldırın.');
            }

            $group = $type === Kind::Group || ($child && $group);

            if ($type === Kind::Group && ! filter_var($rows[$index + 1]['child'] ?? false, FILTER_VALIDATE_BOOL)) {
                $rules["$path.type"][] = $this->fails('Grubun hemen altına en az bir alan ekleyin ve o alanda "Üstündeki grubun alanı" seçeneğini işaretleyin.');
            }
        }

        return $rules;
    }

    private function fails(string $message): Closure
    {
        return fn (string $attribute, mixed $value, Closure $fail) => $fail(__($message));
    }

    private function freeBase(bool $archive): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($archive) {
            $id = $this->route('type') ?? $this->route('id');
            $bases = TypeRepository::bases((array) $this->input('base'), (array) $this->input('heading'), (string) $value);

            if (! isset($bases[config('site.default_locale')])) {
                $fail(__('Adres üretilemedi. "Adres" alanına harflerden oluşan kısa bir ad yazın.'));
            }

            foreach ($bases as $locale => $base) {
                if ($problem = app(Types::class)->baseProblem($base, $locale, $id === null ? null : (int) $id, $archive)) {
                    $fail($problem);
                }
            }
        };
    }

    public function attributes(): array
    {
        $attributes = ['title' => __('Ad')];

        foreach (array_merge(...array_values(TypeController::groups())) as $field) {
            $attributes += $field->attributes();
        }

        foreach (array_keys((array) $this->input('repeaters.fields')) as $index) {
            foreach (TypeController::fieldFields() as $field) {
                $attributes += $field->attributes("repeaters.fields.$index.");
            }
        }

        return $attributes;
    }
}
