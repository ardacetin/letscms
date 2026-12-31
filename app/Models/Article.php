<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use App\Enums\ArticleType;
use App\Models\Concerns\HasSeo;
use App\Panel\TracksEdits;
use App\Webhook\AnnouncesChanges;
use Illuminate\Database\Eloquent\Builder;

class Article extends Model
{
    use AnnouncesChanges;
    use HasBlocks;
    use HasMedias;
    use HasRevisions;
    use HasSeo;
    use HasSlug;
    use HasTranslation;
    use TracksEdits;

    protected $fillable = ['published', 'type', 'publish_start_date', 'category', 'author_name', 'noindex'];

    protected $attributes = ['type' => 'news'];

    protected $casts = ['publish_start_date' => 'datetime', 'noindex' => 'boolean'];

    public $translatedAttributes = ['title', 'summary', 'author_title', 'seo_title', 'seo_description'];

    public $slugAttributes = ['title'];

    public function __construct(array $attributes = [])
    {
        $this->mediasParams['author'] = ['default' => [['name' => 'default', 'ratio' => 1]]];

        parent::__construct($attributes);
    }

    public function typeEnum(): ArticleType
    {
        return ArticleType::tryFrom((string) $this->type) ?? ArticleType::News;
    }

    /** Geçerli dilde herkese açık kayıtlar, yeniden eskiye. */
    public function scopePublicListing(Builder $query): Builder
    {
        return $query->published()->visible()->withActiveTranslations()
            ->with(['slugs', 'medias'])
            ->orderByDesc('publish_start_date')
            ->orderByDesc('id');
    }
}
