<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\Request;
use App\Models\Redirect;
use App\Support\ContentResolver;
use App\Support\RedirectResolver;
use App\Support\SitePath;
use Closure;

class RedirectRequest extends Request
{
    protected function prepareForValidation(): void
    {
        // Geçerli yollar tek biçimde saklanır; geçersizler kuralın yakalaması için olduğu gibi kalır.
        foreach (['from_path', 'to_path'] as $field) {
            if (is_string($this->input($field)) && $path = SitePath::normalize($this->input($field))) {
                $this->merge([$field => $path]);
            }
        }
    }

    public function rulesForCreate(): array
    {
        return $this->redirectRules();
    }

    public function rulesForUpdate(): array
    {
        return $this->redirectRules();
    }

    private function redirectRules(): array
    {
        return [
            'from_path' => ['bail', 'required', 'string', 'max:500', $this->internalPathRule(), $this->sourceRule()],
            'to_path' => ['bail', 'required', 'string', 'max:500', $this->internalPathRule(), $this->loopRule()],
        ];
    }

    private function internalPathRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $path = SitePath::normalize($value);

            if ($path === null) {
                $fail(__('Yalnızca site içi adres yazın (ör. /yeni-sayfa). Dış adreslere yönlendirme yapılamaz.'));
            } elseif (SitePath::isReserved($path)) {
                $fail(__('Yönetim paneli ve sistem adresleri yönlendirilemez.'));
            }
        };
    }

    private function sourceRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $exists = Redirect::query()
                ->where('from_path', $value)
                ->when($this->redirectId(), fn ($query, $id) => $query->whereKeyNot($id))
                ->exists();

            if ($exists) {
                $fail(__('Bu eski adres için zaten bir yönlendirme var.'));
            } elseif ($value === '/' || app(ContentResolver::class)->resolve($value)) {
                $fail(__('Bu adreste yayında bir içerik var. Yönlendirme yalnızca kullanılmayan adresler içindir.'));
            }
        };
    }

    private function loopRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $from = SitePath::normalize($this->input('from_path'));

            if ($from !== null && app(RedirectResolver::class)->wouldLoop($from, $value, $this->redirectId())) {
                $fail(__('Bu yönlendirme bir döngü oluşturuyor.'));
            }
        };
    }

    private function redirectId(): ?int
    {
        return ($id = $this->route('redirect')) === null ? null : (int) $id;
    }

    public function attributes(): array
    {
        return ['from_path' => __('Eski adres'), 'to_path' => __('Yeni adres')];
    }
}
