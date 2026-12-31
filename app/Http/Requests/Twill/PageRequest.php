<?php

namespace App\Http\Requests\Twill;

use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\PageTemplate;
use App\Models\Page;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageRequest extends ContentRequest
{
    protected function slugRules(): array
    {
        return [...parent::slugRules(), $this->reservedSlugRule()];
    }

    /** Adres yazılmazsa başlıktan üretilir; aynı kural ona da uygulanır. */
    protected function titleRules(): array
    {
        return [...parent::titleRules(), function (string $attribute, mixed $value, Closure $fail) {
            if (blank($this->input('slug.'.Str::afterLast($attribute, '.')))) {
                $this->reservedSlugRule()($attribute, $value, $fail);
            }
        }];
    }

    protected function ownRules(): array
    {
        return [
            'template' => ['sometimes', 'required', Rule::enum(PageTemplate::class), $this->uniqueTemplateRule()],
            'form_id' => ['nullable', Rule::exists('forms', 'id')->whereNull('deleted_at')],
            'card_design' => ['nullable', Rule::in([SiteDesign::SITE_DEFAULT, ...app(SiteDesign::class)->allowed(Family::Card)])],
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
                $fail(__('":template" düzeni zaten ":other" sayfasında kullanılıyor.', ['template' => $template->label(), 'other' => $other->title]));
            }
        };
    }
}
