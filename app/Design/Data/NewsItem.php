<?php

namespace App\Design\Data;

use App\Design\SiteDesign;
use App\Models\Article;
use App\Support\SiteTime;
use App\Support\SiteUrls;
use Carbon\CarbonInterface;

/** Haber kartı ve manşet görünümlerinin kullandığı haber. */
final readonly class NewsItem
{
    /**
     * @param  array{key: string, label: string, tone: int}|null  $category
     * @param  array{name: string, title: string, picture: ?array}|null  $author
     * @param  array<string, mixed>|null  $picture
     */
    public function __construct(
        public string $title,
        public string $url,
        public string $summary = '',
        public string $type = '',
        public ?CarbonInterface $date = null,
        public ?array $category = null,
        public ?array $author = null,
        public ?array $picture = null,
    ) {}

    /**
     * @param  iterable<Article>  $articles
     * @return list<self>
     */
    public static function list(iterable $articles): array
    {
        return array_values(array_map(self::fromArticle(...), [...$articles]));
    }

    public static function fromArticle(Article $article): self
    {
        $locale = app()->getLocale();

        return new self(
            title: (string) $article->title,
            url: (string) app(SiteUrls::class)->article($article, $locale),
            summary: (string) $article->summary,
            type: $article->typeEnum()->publicLabel(),
            date: SiteTime::local($article->publish_start_date),
            category: app(SiteDesign::class)->category($article->category, $locale),
            author: blank($article->author_name) ? null : [
                'name' => $article->author_name,
                'title' => (string) $article->author_title,
                'picture' => $article->picture('author', [160, 320]),
            ],
            picture: $article->picture('cover', [400, 640, 960, 1600]),
        );
    }

    /** Kategori yoksa içerik türü (Haber, Duyuru) gösterilir. */
    public function label(): string
    {
        return $this->category['label'] ?? $this->type;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->author['name'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(implode('', array_map(
            fn (string $word) => mb_substr($word, 0, 1),
            array_slice([reset($words) ?: '', count($words) > 1 ? end($words) : ''], 0, 2),
        )));
    }
}
