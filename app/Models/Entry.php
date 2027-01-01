<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasFiles;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Behaviors\Sortable;
use A17\Twill\Models\Model;
use App\Entries\Types;
use App\Enums\EntryFieldType;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\KeepsOrder;
use App\Models\Concerns\KeepsSlugs;
use App\Models\Concerns\SlugsWithinType;
use App\Models\Translations\EntryTranslation;
use App\Panel\TracksEdits;
use App\Webhook\AnnouncesChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Collection;

/** İçerik türünün bir kaydı (ör. tek bir proje). */
class Entry extends Model implements Sortable
{
    use AnnouncesChanges;
    use HasBlocks;
    use HasFiles;
    use HasMedias;
    use HasPosition, KeepsOrder {
        KeepsOrder::setNewOrder insteadof HasPosition;
    }
    use HasRevisions;
    use HasSeo;
    use HasTranslation;
    use KeepsSlugs, SlugsWithinType {
        SlugsWithinType::handleSlugsOnSave insteadof KeepsSlugs;
        SlugsWithinType::getSlugParams insteadof KeepsSlugs;
        KeepsSlugs::handleSlugsOnSave as keepSlugs;
        KeepsSlugs::getSlugParams as titleSlugParams;
    }
    use TracksEdits;

    /** Adresin üretilmesi için gereken ilişkiler; listelerde önceden yüklenir. */
    public const ADDRESS = ['slugs'];

    protected $fillable = ['published', 'type_id', 'position', 'publish_start_date', 'noindex', 'data', 'terms'];

    protected $casts = ['publish_start_date' => 'datetime', 'noindex' => 'boolean', 'data' => 'array', 'terms' => 'array', 'type_id' => 'integer'];

    public $translatedAttributes = ['title', 'summary', 'seo_title', 'seo_description'];

    public $slugAttributes = ['title'];

    /** Tür, her listede yeniden sorgulanmasın diye ortak kayıttan gelir. */
    protected function type(): Attribute
    {
        return Attribute::get(fn (): ?Type => app(Types::class)->find((int) $this->type_id))->withoutObjectCaching();
    }

    /** Görsel ve galeri alanları da medya rolüdür. */
    public function getMediasParams(): array
    {
        return $this->mediasParams + array_fill_keys(app(Types::class)->roles(EntryFieldType::Image, EntryFieldType::Gallery), ['default' => [['name' => 'default', 'ratio' => 0]]]);
    }

    /** @return list<string> */
    public function getFilesParamsAttribute(): array
    {
        return app(Types::class)->roles(EntryFieldType::Document);
    }

    /** Türün sıralamasıyla, geçerli dilde herkese açık kayıtlar. */
    public function scopePublicListing(Builder $query, Type $type): Builder
    {
        $query->where('type_id', $type->id)->published()->visible()->withActiveTranslations()->with(['slugs', 'medias', 'translations']);
        $sort = $type->option('sort');
        $date = str_starts_with($sort, 'tarih') ? $type->definition()->first(EntryFieldType::Date, EntryFieldType::Moment) : null;

        return match (true) {
            $sort === 'elle' => $query->orderBy('position')->orderBy('id'),
            $sort === 'eski' => $query->orderBy('publish_start_date')->orderBy('id'),
            $sort === 'ad' => $query->orderBy(EntryTranslation::query()->select('title')->whereColumn('entry_id', 'entries.id')->where('locale', app()->getLocale())->limit(1))->orderBy('id'),
            $date !== null => $query->orderByRaw('json_extract(data, ?) is null', ["$.$date->name"])->orderBy("data->$date->name", $sort === 'tarih' ? 'asc' : 'desc')->orderBy('id'),
            default => $query->orderByDesc('publish_start_date')->orderByDesc('id'),
        };
    }

    /** @return Collection<int, Term> kaydın kategorileri, türdeki sırasıyla */
    public function categories(): Collection
    {
        return app(Types::class)->terms((int) $this->type_id)->only(array_map(intval(...), (array) $this->terms))->values();
    }
}
