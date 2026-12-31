<?php

namespace App\Http\Requests\Front;

use App\Site\Site;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Hata metinleri formun gösterildiği dilde olsun.
        if (in_array($this->input('locale'), app(Site::class)->locales(), true)) {
            app()->setLocale($this->input('locale'));
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('site.contact.name'),
            'email' => __('site.contact.email'),
            'message' => __('site.contact.message'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#iletisim-formu';
    }
}
