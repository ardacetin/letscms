<?php

namespace App\Entries;

use App\Models\Entry;
use App\Models\Term;
use App\Models\Type;
use App\Support\SiteTime;
use App\Support\SiteUrls;
use Carbon\CarbonInterface;

/** Listede ve "İçerik listesi" bloğunda görünen kayıt. */
final readonly class EntryCard
{
    /**
     * @param  ?string  $url  kaydın kendi sayfası yoksa null
     * @param  list<string>  $categories
     * @param  array<string, mixed>|null  $picture
     * @param  list<array{label: string, values: list<array{text: string, href: ?string}>}>  $facts
     */
    public function __construct(
        public string $title,
        public ?string $url = null,
        public string $summary = '',
        public ?CarbonInterface $date = null,
        public array $categories = [],
        public ?array $picture = null,
        public array $facts = [],
    ) {}

    /**
     * @param  iterable<Entry>  $entries
     * @return list<self>
     */
    public static function list(iterable $entries, Type $type): array
    {
        return array_values(array_map(fn (Entry $entry) => self::from($entry, $type), [...$entries]));
    }

    private static function from(Entry $entry, Type $type): self
    {
        $view = EntryView::of($entry);

        return new self(
            title: (string) $entry->title,
            url: app(SiteUrls::class)->entry($entry, app()->getLocale()),
            summary: (string) $entry->summary,
            date: $type->option('dates') ? SiteTime::local($entry->publish_start_date) : null,
            categories: $type->option('categories') ? $entry->categories()->map(fn (Term $term) => $term->name())->all() : [],
            picture: $entry->picture('cover', [400, 640, 960]) ?? $view->firstPicture(),
            facts: $view->facts(card: true),
        );
    }
}
