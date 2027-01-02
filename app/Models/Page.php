<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Block;
use A17\Twill\Models\Model;
use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\PageTemplate;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\KeepsSlugs;
use App\Panel\TracksEdits;
use App\Support\PageTree;
use App\Webhook\AnnouncesChanges;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use AnnouncesChanges;
    use HasBlocks;
    use HasMedias;
    use HasRevisions;
    use HasSeo;
    use HasTranslation;
    use KeepsSlugs;
    use TracksEdits;

    /** Adresin üretilmesi için gereken ilişkiler; listelerde önceden yüklenir. */
    public const ADDRESS = ['slugs', 'parent.slugs', 'parent.parent.slugs'];

    protected $fillable = ['published', 'template', 'parent_id', 'card_design', 'form_id', 'noindex', 'hide_title'];

    protected $attributes = ['template' => 'standard'];

    protected $casts = ['noindex' => 'boolean', 'hide_title' => 'boolean'];

    public $translatedAttributes = ['title', 'summary', 'seo_title', 'seo_description'];

    public $slugAttributes = ['title'];

    protected static function booted(): void
    {
        // Ana sayfa ve haber listesi her zaman ana düzeydedir; düzen değişince eski seçim kalmaz.
        static::saving(fn (self $page) => $page->templateEnum()->allowsHierarchy() ? null : $page->parent_id = null);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** En üstten başlayarak üst sayfalar. @return list<Page> */
    public function ancestors(): array
    {
        $line = [];

        for ($page = $this->parent; $page !== null && count($line) < PageTree::LEVELS - 1; $page = $page->parent) {
            array_unshift($line, $page);
        }

        return $line;
    }

    /** Ziyaretçinin o dilde açabileceği üst sayfalar. @return list<Page> */
    public function openAncestors(string $locale): array
    {
        return array_values(array_filter($this->ancestors(), fn (self $page) => $page->published && $page->hasActiveTranslation($locale)));
    }

    public function templateEnum(): PageTemplate
    {
        return PageTemplate::tryFrom((string) $this->template) ?? PageTemplate::Standard;
    }

    public function isHome(): bool
    {
        return $this->templateEnum() === PageTemplate::Home;
    }

    /** Ana sayfada başlık bandı yoktur; ilk blok başlıklı bir açılış alanıysa h1 odur. */
    public function headingComesFromFirstBlock(): bool
    {
        return $this->openingBlock() !== null;
    }

    /** Sayfa, üzerine saydam üst menü binebilecek görselli bir açılışla mı başlıyor? */
    public function opensWithOverlay(): bool
    {
        $block = $this->openingBlock();
        $design = app(SiteDesign::class)->resolve(Family::Hero, $block?->input('design'));

        return $block !== null
            && app(DesignRegistry::class)->find(Family::Hero, $design)['overlay']
            && $block->imageObject('hero_image') !== null;
    }

    private function openingBlock(): ?Block
    {
        $first = $this->isHome() ? $this->blocks->whereNull('parent_id')->sortBy('position')->first() : null;

        return $first?->type === 'app-hero' && filled($first->translatedInput('title')) ? $first : null;
    }

    /** Ana sayfa silinirse sitenin kök adresi, üst sayfa silinirse alt sayfaların adresi bozulur. */
    public function canDeleteSafely(): bool
    {
        return $this->deleteObstacle() === null;
    }

    public function deleteObstacle(): ?string
    {
        return match (true) {
            $this->isHome() => __('Ana sayfa silinemez.'),
            $this->relationLoaded('children') ? $this->children->isNotEmpty() : $this->children()->exists() => __('Alt sayfası olan sayfa silinemez. Önce alt sayfalarını taşıyın veya silin.'),
            default => null,
        };
    }

    public function getCanDeleteAttribute(): bool
    {
        return $this->canDeleteSafely();
    }
}
