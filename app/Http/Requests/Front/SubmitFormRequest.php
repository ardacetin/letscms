<?php

namespace App\Http\Requests\Front;

use App\Enums\FormFieldType;
use App\Models\Form;
use App\Site\Site;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Kuralları panelde kurulan formun alanlarından üretir. */
class SubmitFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless((bool) $this->form()->published, 404);
        $this->errorBag = 'form-'.$this->form()->id;

        return true;
    }

    protected function prepareForValidation(): void
    {
        // Hata metinleri formun gösterildiği dilde olsun.
        if (in_array($this->input('locale'), app(Site::class)->locales(), true)) {
            app()->setLocale($this->input('locale'));
        }
    }

    public function rules(): array
    {
        return collect($this->form()->inputs())->mapWithKeys(fn (array $input) => [$input['name'] => [
            $input['required'] ? ($input['type'] === FormFieldType::Checkbox ? 'accepted' : 'required') : 'nullable',
            ...match ($input['type']) {
                FormFieldType::Checkbox => [],
                FormFieldType::Select => ['string', Rule::in($input['options'])],
                FormFieldType::Email => ['string', 'email', 'max:'.$input['max']],
                FormFieldType::Phone => ['string', 'regex:/^[0-9 +()\-]{7,}$/', 'max:'.$input['max']],
                FormFieldType::Message => ['string', 'max:'.$input['max'], ...($input['required'] ? ['min:10'] : [])],
                default => ['string', 'max:'.$input['max'], 'not_regex:/[\r\n]/'],
            },
        ]])->all();
    }

    public function attributes(): array
    {
        return array_column($this->form()->inputs(), 'label', 'name');
    }

    /** @return list<array{type: FormFieldType, label: string, value: string}> */
    public function answers(): array
    {
        $values = $this->validated();

        return array_map(fn (array $input) => [
            'type' => $input['type'],
            'label' => $input['label'],
            'value' => $input['type'] === FormFieldType::Checkbox
                ? __(empty($values[$input['name']]) ? 'site.contact.no' : 'site.contact.yes')
                : (string) ($values[$input['name']] ?? ''),
        ], $this->form()->inputs());
    }

    private function form(): Form
    {
        return $this->route('form');
    }

    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#form-'.$this->form()->id;
    }
}
