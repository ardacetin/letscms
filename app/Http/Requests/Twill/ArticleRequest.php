<?php

namespace App\Http\Requests\Twill;

use App\Enums\ArticleType;
use Illuminate\Validation\Rule;

class ArticleRequest extends ContentRequest
{
    protected function ownRules(): array
    {
        return [
            'type' => ['sometimes', 'required', Rule::enum(ArticleType::class)],
        ];
    }
}
