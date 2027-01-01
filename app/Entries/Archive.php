<?php

namespace App\Entries;

use App\Models\Entry;
use App\Models\Term;
use App\Models\Type;
use App\Support\SiteUrls;
use Illuminate\Pagination\LengthAwarePaginator;

/** Bir türün liste sayfası: seçili kategori ve sayfadaki kayıtlar. */
final readonly class Archive
{
    /** @param list<array{label: string, url: string, active: bool}> $filters */
    private function __construct(
        public LengthAwarePaginator $entries,
        /** @var list<EntryCard> */
        public array $cards,
        public array $filters,
        public ?Term $category,
    ) {}

    /** Tanımsız kategori ve var olmayan sayfa numarası boş liste yerine 404 verir. */
    public static function of(Type $type, ?string $category = null): self
    {
        $locale = app()->getLocale();
        $path = app(SiteUrls::class)->type($type, $locale) ?? '';
        $terms = $type->option('categories') ? self::usedTerms($type) : collect();
        $term = $category === null ? null : $terms->first(fn (Term $term) => $term->key($locale) === $category);
        abort_if($category !== null && $term === null, 404);

        $entries = Entry::query()->publicListing($type)
            ->when($term, fn ($query) => $query->whereJsonContains('terms', $term->id))
            ->paginate(max(1, (int) $type->option('per_page')))
            ->withPath($path)->appends(array_filter(['kategori' => $category]));
        abort_if($entries->currentPage() > 1 && $entries->isEmpty(), 404);

        $filters = $terms->count() < 2 && $term === null ? [] : [
            ['label' => __('site.entry.all'), 'url' => $path, 'active' => $term === null],
            ...$terms->map(fn (Term $each) => ['label' => $each->name(), 'url' => $path.'?'.http_build_query(['kategori' => $each->key($locale)]), 'active' => $each->is($term)])->values()->all(),
        ];

        return new self($entries, EntryCard::list($entries->items(), $type), $filters, $term);
    }

    /** Bu dilde kaydı olmayan kategori süzgeçte görünmez. */
    private static function usedTerms(Type $type)
    {
        $used = Entry::query()->where('type_id', $type->id)->published()->visible()->withActiveTranslations()->pluck('terms')->flatten()->filter()->unique()->all();

        return app(Types::class)->terms($type->id)->only($used);
    }
}
