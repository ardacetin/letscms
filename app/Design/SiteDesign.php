<?php

namespace App\Design;

/**
 * Sitenin tasarım seçimleri: site.json içindeki "design", "services" ve
 * "categories" bölümleri.
 *
 * Eski veya geçersiz bir değer sayfayı düşürmez; sıradaki güvenli seçenek
 * kullanılır ve sorun site:check çıktısında görünür.
 */
class SiteDesign
{
    /** @var list<string> */
    private array $errors = [];

    /** @var array<string, list<string>> */
    private array $allowed = [];

    /** @var array<string, string> */
    private array $defaults = [];

    /** @var array<string, scalar> */
    private array $tokens = [];

    /** @var array<string, array<string, string>> */
    private array $services = [];

    /** @var array<string, array<string, string>> anahtar => dil => ad */
    private array $categories = [];

    public function __construct(
        private readonly DesignRegistry $registry,
        array $design = [],
        array $services = [],
        array $categories = [],
    ) {
        foreach (Family::cases() as $family) {
            $this->readFamily($family, $design[$family->value] ?? null);
        }

        foreach ($design['tokens'] ?? [] as $name => $value) {
            ThemeTokens::isValid($name, $value)
                ? $this->tokens[$name] = $value
                : $this->errors[] = "design.tokens.$name değeri geçersiz veya izinli değil.";
        }

        foreach (array_diff(array_keys($design), [...array_column(Family::cases(), 'value'), 'tokens']) as $unknown) {
            $this->errors[] = "design.$unknown tanınmıyor.";
        }

        $this->readServices($services);
        $this->readCategories($categories);
    }

    private function readFamily(Family $family, mixed $value): void
    {
        $name = $family->value;
        $known = array_keys($this->registry->family($family));
        $safe = $this->registry->safeDefault($family);
        $default = $family->chosenByEditor() ? ($value['default'] ?? null) : $value;

        if ($default !== null && ! in_array($default, $known, true)) {
            $this->errors[] = "design.$name için \"".(is_scalar($default) ? $default : '?')."\" adlı bir görünüm yok; \"$safe\" kullanılıyor.";
            $default = null;
        }

        $this->defaults[$name] = $default ?? $safe;

        if (! $family->chosenByEditor()) {
            $this->allowed[$name] = [$this->defaults[$name]];

            return;
        }

        $allowed = (array) ($value['allowed'] ?? $known);

        foreach (array_diff($allowed, $known) as $unknown) {
            $this->errors[] = "design.$name.allowed içindeki \"$unknown\" adlı bir görünüm yok.";
        }

        // Varsayılan her zaman seçilebilir; sıra kayıt listesindeki sıradır.
        $this->allowed[$name] = array_values(array_intersect($known, [...$allowed, $this->defaults[$name]]));
    }

    private function readServices(array $services): void
    {
        $required = ['search' => 'action', 'newsletter' => 'action', 'donation' => 'url'];

        foreach ($services as $name => $service) {
            $address = is_array($service) ? ($service[$required[$name] ?? ''] ?? null) : null;

            // Site içi arama sayfası veya https adresi. Diğer her şey bağlı değil sayılır.
            if (! is_string($address) || ! preg_match('#^(https://[^\s"<>]+|/(?!/)[^\s"<>]*)$#', $address)) {
                $this->errors[] = "services.$name eksik veya geçersiz; bu hizmet sitede gösterilmiyor.";

                continue;
            }

            $this->services[$name] = array_filter($service, 'is_string') + ['field' => $name === 'search' ? 'q' : 'email'];
        }
    }

    private function readCategories(array $categories): void
    {
        foreach ($categories as $category) {
            $key = $category['key'] ?? '';

            if (! is_string($key) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $key) || blank($category['label'][config('site.default_locale')] ?? null)) {
                $this->errors[] = 'categories içindeki her kaydın küçük harfli bir "key" ve Türkçe "label" değeri olmalı.';

                continue;
            }

            $this->categories[$key] = $category['label'];
        }
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return list<string> */
    public function allowed(Family $family): array
    {
        return $this->allowed[$family->value];
    }

    public function default(Family $family): string
    {
        return $this->defaults[$family->value];
    }

    /** Kaydedilmiş seçim; tanınmıyorsa veya bu sitede kapalıysa sitenin varsayılanı. */
    public function resolve(Family $family, ?string $id = null): string
    {
        return in_array($id, $this->allowed($family), true) ? $id : $this->default($family);
    }

    /**
     * Görünüm adı. Laravel aynı adı önce resources/sites/<anahtar>/views, sonra
     * resources/views altında arar; hiçbirinde yoksa ailenin güvenli varsayılanı kullanılır.
     */
    public function view(Family $family, ?string $id = null): string
    {
        $view = $this->registry->find($family, $this->resolve($family, $id))['view'];

        return view()->exists($view)
            ? $view
            : $this->registry->find($family, $this->registry->safeDefault($family))['view'];
    }

    /** @return array<string, string> panel seçim listesi: kimlik => Türkçe ad */
    public function options(Family $family): array
    {
        return array_map(
            fn (array $design) => $design['name'],
            array_intersect_key($this->registry->family($family), array_flip($this->allowed($family))),
        );
    }

    /** Seçili üst menü geniş ekranda sol sütun mu? */
    public function hasAside(): bool
    {
        return $this->registry->find(Family::Header, $this->default(Family::Header))['aside'];
    }

    /** Seçili üst menü veya alt bilgi verilen alanı kullanıyor mu? */
    public function chromeUses(string $field): bool
    {
        foreach ([Family::Header, Family::Footer] as $family) {
            if (in_array($field, $this->registry->find($family, $this->default($family))['fields'], true)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, string>|null hizmet bağlı değilse null */
    public function service(string $name): ?array
    {
        return $this->services[$name] ?? null;
    }

    /** @return array<string, array<string, string>> */
    public function categories(): array
    {
        return $this->categories;
    }

    /** @return array{key: string, label: string, tone: int}|null */
    public function category(?string $key, string $locale): ?array
    {
        $position = array_search($key, array_keys($this->categories), true);

        return $position === false ? null : [
            'key' => $key,
            'label' => $this->categories[$key][$locale] ?? $this->categories[$key][config('site.default_locale')],
            // Temada altı kategori rengi tanımlıdır; yedinci kategori başa döner.
            'tone' => $position % 6 + 1,
        ];
    }

    /** @return array<string, scalar> */
    public function tokens(): array
    {
        return $this->tokens;
    }

    public function css(): string
    {
        return ThemeTokens::css($this->tokens);
    }

    /** @return list<string> */
    public function fontEntries(): array
    {
        return ThemeTokens::fontEntries($this->tokens);
    }

    /** site.json içine yazılabilen biçim; yalnızca denetlenmiş değerler. */
    public function toArray(): array
    {
        $result = [];

        foreach (Family::cases() as $family) {
            $result[$family->value] = $family->chosenByEditor()
                ? ['default' => $this->default($family), 'allowed' => $this->allowed($family)]
                : $this->default($family);
        }

        return $this->tokens === [] ? $result : $result + ['tokens' => $this->tokens];
    }
}
