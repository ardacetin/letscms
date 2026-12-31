<?php

namespace App\Http\Requests\Twill;

use App\Design\SiteDesign;
use App\Enums\ArticleType;
use Illuminate\Validation\Rule;

class ArticleRequest extends ContentRequest
{
    protected function ownRules(): array
    {
        return [
            'type' => ['sometimes', 'required', Rule::enum(ArticleType::class)],
            'category' => ['nullable', Rule::in(array_keys(app(SiteDesign::class)->categories()))],
            'author_name' => ['nullable', 'string', 'max:120'],
            'author_title.*' => ['nullable', 'string', 'max:120'],
        ];
    }
}
