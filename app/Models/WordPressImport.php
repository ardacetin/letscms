<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Bir WordPress aktarımı: okunan dosyalar, yöneticinin seçimleri ve nerede kalındığı. */
class WordPressImport extends Model
{
    protected $table = 'wordpress_imports';

    protected $guarded = [];

    protected $casts = ['files' => 'array', 'info' => 'array', 'options' => 'array', 'position' => 'integer', 'finished_at' => 'datetime'];

    /** Bitmemiş aktarım; aynı anda yalnızca bir tane olur. */
    public static function current(): ?self
    {
        return self::query()->where('status', '!=', 'bitti')->latest('id')->first();
    }

    /** @return Builder<WordPressRecord> */
    public function records(): Builder
    {
        return WordPressRecord::query()->where('import_id', $this->id);
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['okunuyor', 'calisiyor'], true);
    }

    public function option(string $name): mixed
    {
        return $this->options[$name] ?? null;
    }

    public function count(string $name, int $by = 1): void
    {
        $info = $this->info;
        $info['sayac'][$name] = ($info['sayac'][$name] ?? 0) + $by;
        $this->info = $info;
    }
}
