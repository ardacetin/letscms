<?php

namespace App\Http\Requests\Twill;

use App\Design\Family;
use App\Design\SiteDesign;
use App\Entries\Types;
use App\Enums\PageTemplate;
use App\Models\Page;
use App\Support\PageTree;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageRequest extends ContentRequest
{
    /** Twill formu "parent_id" yerine kendi eski değerini gönderir; seçim "ust_sayfa" alanındadır. */
    protected function prepareForValidation(): void
    {
        if ($this->has('ust_sayfa')) {
            $this->merge(['ust_sayfa' => $this->input('ust_sayfa') ?: null, 'parent_id' => $this->input('ust_sayfa') ?: null]);
        }
    }

    protected function slugRules(): array
    {
        return [...parent::slugRules(), $this->reservedSlugRule(), $this->typeSlugRule()];
    }

    /** Adres yazılmazsa başlıktan üretilir; aynı kural ona da uygulanır. */
    protected function titleRules(): array
    {
        return [...parent::titleRules(), function (string $attribute, mixed $value, Closure $fail) {
            if (blank($this->input('slug.'.Str::afterLast($attribute, '.')))) {
                $this->reservedSlugRule()($attribute, $value, $fail);
                $this->typeSlugRule()($attribute, $value, $fail);
            }
        }];
    }

    /** Üst sayfası olmayan sayfa, içerik türünün liste sayfasıyla aynı adreste duramaz. */
    private function typeSlugRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $type = blank($this->input('parent_id')) ? app(Types::class)->at(Str::slug((string) $value), Str::afterLast($attribute, '.'), archive: true) : null;

            if ($type !== null) {
                $fail(__('Bu adreste ":type" türünün liste sayfası var. Başka bir adres yazın.', ['type' => $type->title]));
            }
        };
    }

    protected function ownRules(): array
    {
        return [
            'template' => ['sometimes', 'required', Rule::enum(PageTemplate::class), $this->uniqueTemplateRule()],
            $this->has('ust_sayfa') ? 'ust_sayfa' : 'parent_id' => ['nullable', 'integer', $this->parentRule()],
            'form_id' => ['nullable', Rule::exists('forms', 'id')->whereNull('deleted_at')],
            'card_design' => ['nullable', Rule::in([SiteDesign::SITE_DEFAULT, ...app(SiteDesign::class)->allowed(Family::Card)])],
        ];
    }

    private function pageId(): ?int
    {
        $id = $this->route('page') ?? $this->route('id');

        return $id === null ? null : (int) $id;
    }

    private function parentRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $hierarchy = PageTemplate::tryFrom((string) $this->input('template'))?->allowsHierarchy() ?? true;

            if ($hierarchy && ! isset(app(PageTree::class)->parentChoices($this->pageId())[(int) $value])) {
                $fail(__('Seçtiğiniz sayfa üst sayfa olamaz. Sayfa kendisinin veya alt sayfasının altına konamaz, adres en fazla :levels düzeydir.', ['levels' => PageTree::LEVELS]));
            }
        };
    }

    private function uniqueTemplateRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $template = PageTemplate::tryFrom((string) $value);

            if (! $template?->isUnique()) {
                return;
            }

            $id = $this->pageId();

            if (! $template->allowsHierarchy() && $id && Page::query()->where('parent_id', $id)->exists()) {
                $fail(__('Bu sayfanın alt sayfaları var; ":template" düzenine geçmeden önce onları taşıyın.', ['template' => $template->label()]));

                return;
            }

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
