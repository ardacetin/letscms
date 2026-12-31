<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Http\Controllers\Twill\FormController;
use App\Models\Form;
use Closure;

class FormRequest extends Request
{
    public function rulesForCreate(): array
    {
        return ['title' => ['required', 'string', 'max:120']];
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

        foreach ((array) $this->input('repeaters.fields') as $index => $question) {
            foreach (FormController::questionFields() as $field) {
                $rules += $field->validation("repeaters.fields.$index.");
            }

            $rules["repeaters.fields.$index.label.$default"][] = 'required';

            if (($question['type'] ?? null) === 'liste') {
                $rules["repeaters.fields.$index.choices.$default"][] = 'required';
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
