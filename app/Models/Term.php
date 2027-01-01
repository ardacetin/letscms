<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Behaviors\Sortable;
use A17\Twill\Models\Model;
use App\Entries\Types;
use App\Models\Concerns\KeepsOrder;
use App\Models\Concerns\KeepsSlugs;
use App\Models\Concerns\SlugsWithinType;
use App\Panel\TracksEdits;

/** İçerik türünün kategorisi. */
class Term extends Model implements Sortable
{
    use HasPosition, KeepsOrder {
        KeepsOrder::setNewOrder insteadof HasPosition;
    }
    use HasTranslation;
    use KeepsSlugs, SlugsWithinType {
        SlugsWithinType::handleSlugsOnSave insteadof KeepsSlugs;
        SlugsWithinType::getSlugParams insteadof KeepsSlugs;
        KeepsSlugs::handleSlugsOnSave as keepSlugs;
        KeepsSlugs::getSlugParams as titleSlugParams;
    }
    use TracksEdits;

    protected $fillable = ['published', 'type_id', 'position'];

    protected $casts = ['type_id' => 'integer'];

    public $translatedAttributes = ['title'];

    public $slugAttributes = ['title'];

    protected static function booted(): void
    {
        static::saved(fn () => app(Types::class)->forget());
        static::deleted(fn () => app(Types::class)->forget());
    }

    /** Çevrilmemiş ad varsayılan dilde görünür. */
    public function name(?string $locale = null): string
    {
        return (string) ($this->translate($locale ?? app()->getLocale())?->title ?: $this->translate(config('site.default_locale'))?->title);
    }

    /** Liste adresindeki süzgeç değeri. */
    public function key(?string $locale = null): string
    {
        return $this->getSlug($locale ?? app()->getLocale()) ?: $this->getSlug(config('site.default_locale'));
    }
}
