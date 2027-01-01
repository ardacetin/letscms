<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;

class TermRequest extends Request
{
    public function rulesForCreate(): array
    {
        return $this->rulesForTranslatedFields([], ['title' => ['required', 'string', 'max:120']]);
    }

    public function rulesForUpdate(): array
    {
        return $this->rulesForCreate();
    }

    public function attributes(): array
    {
        return collect(getLocales())->mapWithKeys(fn (string $locale) => ["title.$locale" => __('Kategori adı').' ('.strtoupper($locale).')'])->all();
    }
}
