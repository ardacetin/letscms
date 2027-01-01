<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Panel\EditorBlocks;
use App\Settings\Settings;
use App\Support\SitePath;
use Closure;
use Illuminate\Support\Str;

/** Sayfa ve haberlerin ortak alan kuralları. */
abstract class ContentRequest extends Request
{
    public function rulesForCreate(): array
    {
        return $this->rulesForTranslatedFields([], [
            'title' => $this->titleRules(),
            'slug' => $this->slugRules(),
        ]);
    }

    public function rulesForUpdate(): array
    {
        return $this->rulesForTranslatedFields($this->ownRules() + ['blocks' => ['nullable', 'array', app(EditorBlocks::class)->rule($this)]], [
            'title' => $this->titleRules(),
            'slug' => $this->slugRules(),
            'summary' => ['nullable', 'string', 'max:300'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ]);
    }

    protected function ownRules(): array
    {
        return [];
    }

    protected function titleRules(): array
    {
        return ['required', 'string', 'max:200'];
    }

    protected function slugRules(): array
    {
        return ['nullable', 'string', 'max:200'];
    }

    protected function reservedSlugRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $slug = Str::slug((string) $value);
            $search = app(Settings::class)->live('entegrasyonlar')['search_own'] && $slug === trans('site.search.base', [], Str::afterLast($attribute, '.'));

            if ($search || in_array($slug, SitePath::reservedSlugs(), true)) {
                $fail(__('Bu adres sistem tarafından kullanılıyor. Başka bir adres yazın.'));
            }
        };
    }

    public function attributes(): array
    {
        $attributes = ['template' => __('Sayfa düzeni'), 'type' => __('Tür'), 'parent_id' => __('Üst sayfa'), 'ust_sayfa' => __('Üst sayfa')];

        foreach (['title' => __('Başlık'), 'slug' => __('Adres'), 'summary' => __('Özet'), 'seo_title' => __('SEO başlığı'), 'seo_description' => __('SEO açıklaması')] as $field => $label) {
            foreach (getLocales() as $locale) {
                $attributes["$field.$locale"] = $label.' ('.strtoupper($locale).')';
            }
        }

        return $attributes;
    }
}
