<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use App\Enums\PageTemplate;
use App\Models\Concerns\HasSeo;

class Page extends Model
{
    use HasBlocks;
    use HasMedias;
    use HasRevisions;
    use HasSeo;
    use HasSlug;
    use HasTranslation;

    protected $fillable = ['published', 'template'];

    protected $attributes = ['template' => 'standard'];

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
        $first = $this->isHome() ? $this->blocks->whereNull('parent_id')->sortBy('position')->first() : null;

        return $first?->type === 'app-hero' && filled($first->translatedInput('title'));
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
