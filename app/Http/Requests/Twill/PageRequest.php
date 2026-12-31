<?php

namespace App\Http\Requests\Twill;

use App\Enums\PageTemplate;
use App\Models\Page;
use Closure;
use Illuminate\Validation\Rule;

class PageRequest extends ContentRequest
{
    protected function slugRules(): array
    {
        return [...parent::slugRules(), $this->reservedSlugRule()];
    }

    protected function ownRules(): array
    {
        return [
            'template' => ['sometimes', 'required', Rule::enum(PageTemplate::class), $this->uniqueTemplateRule()],
        ];
    }

    private function uniqueTemplateRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $template = PageTemplate::tryFrom((string) $value);

            if (! $template?->isUnique()) {
                return;
            }

            $id = $this->route('page') ?? $this->route('id');

            $other = Page::query()
                ->where('template', $template->value)
                ->when($id, fn ($query) => $query->whereKeyNot($id))
                ->first();

            if ($other) {
                $fail("\"{$template->label()}\" düzeni zaten \"{$other->title}\" sayfasında kullanılıyor.");
            }
        };
    }
}
