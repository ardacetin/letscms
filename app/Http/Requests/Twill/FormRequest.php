<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Enums\FormFieldType;
use App\Forms\Templates;
use App\Http\Controllers\Twill\FormController;
use App\Models\Form;
use Closure;
use Illuminate\Validation\Rule;

class FormRequest extends Request
{
    public function rulesForCreate(): array
    {
        return ['title' => ['required', 'string', 'max:120'], 'template' => ['nullable', Rule::in(array_keys(Templates::NAMES))]];
    }

    public function rulesForUpdate(): array
    {
        $rules = ['title' => ['required', 'string', 'max:120']];
        $default = config('site.default_locale');

        foreach (array_merge(...array_values(FormController::groups())) as $field) {
            $rules += $field->validation();
        }

        $rules['recipients'][] = function (string $attribute, mixed $value, Closure $fail) {
            foreach (Form::splitRecipients((string) $value) as $address) {
                if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                    $fail(__('":address" geçerli bir e-posta adresi değil.', ['address' => $address]));
                }
            }
        };

        $rules['closes_at'][] = fn (string $attribute, mixed $value, Closure $fail) => filled($value) && filled($this->input('opens_at'))
            && strtotime((string) $value) <= strtotime((string) $this->input('opens_at')) ? $fail(__('Kapanış zamanı açılıştan sonra olmalı.')) : null;
        $rules['repeaters.fields'] = ['nullable', 'array', 'max:'.Form::MAX_FIELDS];
        $before = [];

        foreach ((array) $this->input('repeaters.fields') as $index => $question) {
            $path = "repeaters.fields.$index";

            foreach (FormController::questionFields() as $field) {
                $rules += $field->validation("$path.");
            }

            $type = FormFieldType::tryFrom((string) ($question['type'] ?? ''));
            $rules["$path.label.$default"][] = 'required';

            if ($type?->hasOptions() || $type === FormFieldType::Quiz) {
                $rules["$path.choices.$default"][] = 'required';
            }

            if ($type === FormFieldType::Hidden) {
                $rules["$path.param"][] = 'required';
            }

            if ($type === FormFieldType::Rating || $type === FormFieldType::Scale) {
                $low = $type === FormFieldType::Rating ? 1 : (int) ($question['low'] ?? 0);
                // Boş bırakılan üst sınır 5 (puan) veya 10 (ölçek) sayılır.
                $rules["$path.high"] = [$type === FormFieldType::Scale && ($low < 0 || $low > 9) ? 'required' : 'nullable', 'integer', 'between:'.($low + 1).','.($low + 10)];
            }

            if ($type === FormFieldType::Number && is_numeric($question['low'] ?? null)) {
                $rules["$path.high"][] = 'min:'.(int) $question['low'];
            }

            // Kayıtlı sorular listede; sıra değiştirilip bağlı soru öne geçirilirse koşul hiç sağlanamaz.
            $rules["$path.when_field"] = ['nullable', function (string $attribute, mixed $value, Closure $fail) use ($before) {
                if (! isset($before[(string) $value])) {
                    $fail(__('Bağlı olunan soru bu alandan önce gelmeli. Soruyu yukarı taşıyın veya "Her zaman göster" seçin.'));
                }
            }];

            if (filled($question['when_field'] ?? null) && ! in_array($question['when_rule'] ?? '', ['dolu', 'bos'], true)) {
                $rules["$path.when_value"][] = 'required';

                // Onay kutusunun ve dosyanın karşılaştırılacak bir metni yoktur; koşul hiç sağlanmazdı.
                if (in_array($before[(string) $question['when_field']] ?? null, [FormFieldType::Checkbox, FormFieldType::Newsletter, FormFieldType::File], true)) {
                    $rules["$path.when_rule"] = [fn (string $attribute, mixed $value, Closure $fail) => $fail(__('Onay kutusuna veya dosyaya bağlı soruda "yanıtlandıysa" ya da "yanıtlanmadıysa" seçin.'))];
                }
            }

            if ($type?->isLayout() === false) {
                $before[(string) ($question['id'] ?? '')] = $type;
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = ['title' => __('Form adı')];

        foreach (array_merge(...array_values(FormController::groups())) as $field) {
            $attributes += $field->attributes();
        }

        foreach (array_keys((array) $this->input('repeaters.fields')) as $index) {
            foreach (FormController::questionFields() as $field) {
                $attributes += $field->attributes("repeaters.fields.$index.");
            }
        }

        return $attributes;
    }
}
