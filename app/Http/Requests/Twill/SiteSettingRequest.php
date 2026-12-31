<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Models\SiteSetting;

class SiteSettingRequest extends Request
{
    public function rulesForUpdate(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\-]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ] + collect(SiteSetting::NETWORKS)->mapWithKeys(
            fn ($label, $key) => [$key.'_url' => ['nullable', 'url:https', 'max:255']],
        )->all();
    }

    public function attributes(): array
    {
        return ['name' => 'Site adı', 'email' => 'E-posta', 'phone' => 'Telefon', 'address' => 'Adres']
            + collect(SiteSetting::NETWORKS)->mapWithKeys(
                fn ($label, $key) => [$key.'_url' => $label.' adresi'],
            )->all();
    }
}
