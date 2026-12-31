<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Support\ExternalUrl;
use App\Support\MenuBuilder;
use Illuminate\Validation\Validator;

class MenuRequest extends Request
{
    public function rulesForUpdate(): array
    {
        return [
            'repeaters.items' => ['nullable', 'array', 'max:40'],
            'repeaters.items.*.label.*' => ['nullable', 'string', 'max:60'],
            'repeaters.items.*.description.*' => ['nullable', 'string', 'max:90'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ($this->input('repeaters.items') ?? [] as $index => $item) {
                if (MenuBuilder::pageId($item) !== null) {
                    continue;
                }

                $number = $index + 1;
                $field = "repeaters.items.$index.url";

                if (blank($item['url'] ?? null)) {
                    $validator->errors()->add($field, "$number. bağlantı için bir iç sayfa seçin veya dış adres yazın.");
                } elseif (ExternalUrl::clean($item['url']) === null) {
                    $validator->errors()->add($field, "$number. bağlantının dış adresi https:// ile başlamalı.");
                } elseif (collect($item['label'] ?? [])->filter()->isEmpty()) {
                    $validator->errors()->add($field, "$number. bağlantı için menü metni yazın.");
                }
            }
        });
    }

    public function attributes(): array
    {
        return ['repeaters.items' => 'Bağlantılar', 'repeaters.items.*.label.*' => 'Menü metni', 'repeaters.items.*.description.*' => 'Kısa açıklama'];
    }
}
