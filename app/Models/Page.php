<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Block;
use A17\Twill\Models\Model;
use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\PageTemplate;
use App\Models\Concerns\HasSeo;
use App\Panel\TracksEdits;
use App\Webhook\AnnouncesChanges;

class Page extends Model
{
    use AnnouncesChanges;
    use HasBlocks;
    use HasMedias;
    use HasRevisions;
    use HasSeo;
    use HasSlug;
    use HasTranslation;
    use TracksEdits;

    protected $fillable = ['published', 'template', 'card_design', 'form_id', 'noindex'];

    protected $attributes = ['template' => 'standard'];

    protected $casts = ['noindex' => 'boolean'];

    public $translatedAttributes = ['title', 'summary', 'seo_title', 'seo_description'];

    public $slugAttributes = ['title'];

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

    /** Ana sayfa silinemez; aksi hâlde sitenin kök adresi 404 verir. */
    public function canDeleteSafely(): bool
    {
        return ! $this->isHome();
    }

    public function getCanDeleteAttribute(): bool
    {
        return $this->canDeleteSafely();
    }
}
