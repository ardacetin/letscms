<?php

namespace App\Settings;

/** Yayımlamayı durduran sorun. "fix" doluysa panel tek düğmeyle taslaklara uygulanacak çözümü önerir. */
final readonly class Problem
{
    /** @param array<string, array<string, mixed>> $fix bölüm => alan => değer */
    public function __construct(public string $message, public array $fix = [], public string $fixLabel = '') {}
}
