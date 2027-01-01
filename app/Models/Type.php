<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Model;
use App\Entries\Definition;
use App\Entries\Types;
use App\Panel\TracksEdits;
use App\Site\Site;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Panelden tanımlanan içerik türü (ör. Portfolyo): alanları, adresi ve sitedeki görünümü. */
class Type extends Model
{
    use HasRevisions;
    use TracksEdits;

    public const MAX_FIELDS = 60;

    public const TEXTS = ['heading', 'base', 'intro', 'seo_title', 'seo_description'];

    public const OPTIONS = ['singular', 'archive', 'detail', 'categories', 'builder', 'dates', 'sort', 'layout', 'per_page', 'hidden', 'noindex'];

    public const DEFAULTS = ['archive' => true, 'detail' => true, 'categories' => true, 'builder' => true, 'dates' => false, 'sort' => 'yeni', 'layout' => 'izgara', 'per_page' => 12, 'hidden' => false, 'noindex' => false];

    public const SORTS = [
        'yeni' => 'Yeniden eskiye', 'eski' => 'Eskiden yeniye', 'ad' => 'Ada göre', 'elle' => 'Elle (listede sürükleyerek)',
        'tarih' => 'Kaydın tarih alanına göre, önce eski', 'tarih-ters' => 'Kaydın tarih alanına göre, önce yeni',
    ];

    public const LAYOUTS = ['izgara' => 'Görsel ızgarası', 'kart' => 'Görsel, özet ve bilgiler', 'liste' => 'Sade liste'];

    protected $fillable = ['published', 'title', 'fields', 'texts', 'options'];

    protected $casts = ['fields' => 'array', 'texts' => 'array', 'options' => 'array', 'old_bases' => 'array'];

    private ?Definition $definition = null;

    protected static function booted(): void
    {
        static::saving(fn (self $type) => $type->rememberBases());
        static::saved(function (self $type) {
            app(Types::class)->forget();
            // Alan adı veya seçeneği değişmiş olabilir; arama metinleri yeniden üretilir.
            DB::table('search_texts')->where('item_type', 'entries')->whereIn('item_id', $type->entries()->select('id'))->delete();
        });
        static::deleted(fn () => app(Types::class)->forget());
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(Term::class);
    }

    public function definition(): Definition
    {
        return $this->definition ??= new Definition((array) $this->fields);
    }

    public function option(string $name): mixed
    {
        return ($this->options ?? [])[$name] ?? self::DEFAULTS[$name] ?? null;
    }

    /** Yazılmamış çeviri varsayılan dildeki metne döner. */
    public function text(string $name, ?string $locale = null): string
    {
        $texts = $this->texts[$name] ?? [];

        return trim((string) ($texts[$locale ?? app()->getLocale()] ?? '')) ?: trim((string) ($texts[app(Site::class)->defaultLocale()] ?? ''));
    }

    public function listTitle(?string $locale = null): string
    {
        return $this->text('heading', $locale) ?: (string) $this->title;
    }

    /** Panelde tek kaydın adı, ör. "Proje". */
    public function entryName(): string
    {
        return (string) $this->option('singular') ?: __('Kayıt');
    }

    /** Liste ve ayrıntı adreslerinin ilk bölümü. */
    public function baseIn(?string $locale = null): string
    {
        return $this->text('base', $locale);
    }

    private function rememberBases(): void
    {
        $before = json_decode((string) ($this->getRawOriginal('texts') ?? ''), true)['base'] ?? [];
        $old = (array) $this->old_bases;

        foreach ($before as $locale => $base) {
            if (filled($base) && $base !== ($this->texts['base'][$locale] ?? null)) {
                $old[$locale] = array_values(array_unique([...($old[$locale] ?? []), $base]));
            }
        }

        $this->old_bases = $old === [] ? null : $old;
        $this->definition = null;
    }
}
