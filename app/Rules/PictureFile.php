<?php

namespace App\Rules;

use App\Support\Svg;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** Dosyanın içeriği adındaki görsel türüyle uyuşmalı. SVG'nin okunabilir bir çizim olması gerekir. */
class PictureFile implements DataAwareRule, ValidationRule
{
    private array $data = [];

    /** @param list<string> $extensions */
    public function __construct(private readonly array $extensions) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = $this->data['qqfilename'] ?? null;
        $extension = is_string($name) ? mb_strtolower(pathinfo($name, PATHINFO_EXTENSION)) : '';
        $valid = $value instanceof UploadedFile && $value->isValid() && ($extension === 'svg'
            ? Svg::clean((string) $value->getContent()) !== null
            // Başka adla gelen SVG temizlenmeden saklanırdı.
            : in_array($value->guessExtension(), array_diff($this->extensions, ['svg']), true) && (getimagesize($value->getPathname())[0] ?? 0) > 0);

        $valid || $fail($extension === 'svg'
            ? __('SVG dosyası okunamadı. Çizimi programınızdan "düz SVG" olarak yeniden kaydedip deneyin; en çok 2 MB olabilir.')
            : __('Yalnızca şu görsel türleri yüklenebilir: :extensions.', ['extensions' => implode(', ', $this->extensions)]));
    }
}
