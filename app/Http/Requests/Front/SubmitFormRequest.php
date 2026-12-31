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

    /**
     * Yanıtlar, formu okuyacak kurumun dilinde: alan adları ve seçenekler sitenin varsayılan dilindedir.
     *
     * @return list<array{type: FormFieldType, label: string, value: string}>
     */
    public function answers(): array
    {
        $values = $this->validated();
        $default = config('site.default_locale');
        $own = array_column($this->form()->inputs($default), null, 'name');

        return array_map(function (array $input) use ($values, $own, $default) {
            $value = (string) ($values[$input['name']] ?? '');
            $read = $own[$input['name']] ?? $input;
            $chosen = $input['type'] === FormFieldType::Select ? array_search($value, $input['options'], true) : false;

            return [
                'type' => $input['type'],
                'label' => $read['label'],
                'value' => match (true) {
                    $input['type'] === FormFieldType::Checkbox => __(empty($values[$input['name']]) ? 'site.contact.no' : 'site.contact.yes', [], $default),
                    // Dillerdeki seçenek sayısı tutmuyorsa sıra güvenilmez; ziyaretçinin seçtiği yazılır.
                    $chosen !== false && count($read['options']) === count($input['options']) => $read['options'][$chosen],
                    default => $value,
                },
            ];
        }, $this->form()->inputs());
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
