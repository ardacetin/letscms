<?php

namespace App\Site;

/**
 * Bu kurulumun hizmet verdiği tek site.
 *
 * Anahtar yalnızca kuruluma özgü SITE_KEY değerinden gelir; istek alan adına
 * bakılmaz ve geçersiz anahtarda başka bir siteye geçilmez.
 */
class Site
{
    public const KEY_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private ?array $definition = null;

    private ?string $error = null;

    /** @var list<string>|null */
    private ?array $locales = null;

    public function __construct(
        private readonly ?string $key,
        private readonly string $basePath,
        private string $defaultLocale = 'tr',
    ) {
        $this->load();
    }

    private function load(): void
    {
        if (blank($this->key)) {
            $this->error = 'SITE_KEY tanımlı değil.';

            return;
        }

        if (! preg_match(self::KEY_PATTERN, $this->key)) {
            $this->error = 'SITE_KEY geçersiz: yalnızca küçük harf, rakam ve tire kullanılabilir.';

            return;
        }

        $file = $this->path('site.json');

        if (! is_file($file)) {
            $this->error = "SITE_KEY \"{$this->key}\" için resources/sites/{$this->key}/site.json bulunamadı.";

            return;
        }

        $definition = json_decode((string) file_get_contents($file), true);

        if (! is_array($definition) || ($definition['key'] ?? null) !== $this->key) {
            $this->error = "resources/sites/{$this->key}/site.json içindeki \"key\" değeri SITE_KEY ile eşleşmiyor.";

            return;
        }

        $locales = $definition['locales'] ?? null;

        if (! is_array($locales) || ($locales[0] ?? null) !== $this->defaultLocale) {
            $this->error = "resources/sites/{$this->key}/site.json içinde \"locales\" \"{$this->defaultLocale}\" ile başlamalı.";

            return;
        }

        $this->definition = $definition;
    }

    public function isValid(): bool
    {
        return $this->error === null;
    }

    public function error(): ?string
    {
        return $this->error;
    }

    public function ensureValid(): void
    {
        if ($this->error !== null) {
            throw new InvalidSite($this->error);
        }
    }

    public function key(): string
    {
        $this->ensureValid();

        return $this->key;
    }

    public function path(string $relative = ''): string
    {
        return rtrim($this->basePath.'/'.$this->key.'/'.$relative, '/');
    }

    /** Panelden seçilen diller; ilk sıradaki varsayılandır. */
    public function useLocales(array $locales, string $default): void
    {
        $this->defaultLocale = $default;
        $this->locales = array_values(array_unique([$default, ...$locales]));
    }

    /** @return list<string> */
    public function locales(): array
    {
        return $this->locales ?? $this->installLocales();
    }

    /** İlk kurulumda açılan diller (site.json). @return list<string> */
    public function installLocales(): array
    {
        return array_values($this->definition['locales'] ?? [$this->defaultLocale]);
    }

    public function defaultLocale(): string
    {
        return $this->defaultLocale;
    }

    /** @return list<string> */
    public function secondaryLocales(): array
    {
        return array_values(array_diff($this->locales(), [$this->defaultLocale]));
    }

    /** site.json içindeki isteğe bağlı bir bölüm. */
    public function section(string $name): array
    {
        return (array) ($this->definition[$name] ?? []);
    }

    /** Vite girdisi: tema stil dosyası. */
    public function themeEntry(): string
    {
        return 'resources/sites/'.$this->key().'/theme.css';
    }
}
