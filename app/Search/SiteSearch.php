<?php

namespace App\Search;

use App\Entries\Types;
use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Support\SiteTime;
use App\Support\SiteUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Yayındaki sayfa ve haberlerde arama. Kuyruk veya cron gerekmez: içeriği değişen
 * kaydın metni silinir, eksik metinler bir sonraki aramada üretilir.
 */
class SiteSearch
{
    public const PER_PAGE = 10;

    private const TABLE = 'search_texts';

    private const TYPES = ['pages' => Page::class, 'articles' => Article::class, 'entries' => Entry::class];

    /** İlk aramada büyük bir arşiv tek ziyaretçiyi bekletmesin; kalanı sonraki aramada tamamlanır. */
    private const BUILD_SECONDS = 3;

    public function __construct(private readonly SiteUrls $urls) {}

    public static function forget(Page|Article|Entry $item): void
    {
        DB::table(self::TABLE)->where(['item_type' => $item->getMorphClass(), 'item_id' => $item->getKey()])->delete();
    }

    /** @return LengthAwarePaginator<int, SearchResult> */
    public function find(SearchTerms $terms, string $locale, int $page): LengthAwarePaginator
    {
        if ($terms->words === []) {
            return new LengthAwarePaginator([], 0, self::PER_PAGE, 1);
        }

        $this->build($locale);
        $score = implode(' + ', array_fill(0, count($terms->words), '(title like ?)'));
        $like = array_map(fn (string $word) => "%$word%", $terms->words);

        $matches = DB::table(self::TABLE)->where('locale', $locale)
            ->where(function (Query $query) use ($locale) {
                foreach (self::TYPES as $type => $model) {
                    $query->orWhere(fn (Query $only) => $only->where('item_type', $type)->whereIn('item_id', $this->visible($model, $locale)->select('id')));
                }
            });

        foreach ($like as $word) {
            $matches->where(fn (Query $query) => $query->where('title', 'like', $word)->orWhere('body', 'like', $word));
        }

        $total = (clone $matches)->count();
        // Başlığında geçen önce, sonra yeni değişen.
        $rows = $matches->orderByRaw("$score desc", $like)->orderByDesc('item_updated_at')->orderByDesc('id')
            ->forPage($page, self::PER_PAGE)->get(['item_type', 'item_id']);

        return new LengthAwarePaginator($this->results($rows, $terms, $locale), $total, self::PER_PAGE, $page);
    }

    /** Ziyaretçiye ve arama motorlarına açık kayıtlar. */
    private function visible(string $model, string $locale): Builder
    {
        return $model::query()->published()->visible()->withActiveTranslations($locale)->where('noindex', false)
            ->when($model === Entry::class, fn (Builder $entries) => $entries->whereIn('type_id', $this->searchableTypes($locale)))
            // O dilde adresi olmayan kaydın gidilecek sayfası da yoktur.
            ->where(fn (Builder $query) => $query
                ->whereHas('slugs', fn (Builder $slugs) => $slugs->where(['locale' => $locale, 'active' => true]))
                ->when($model === Page::class, fn (Builder $pages) => $pages->orWhere('template', PageTemplate::Home->value)));
    }

    /** Kayıtlarının kendi sayfası olan ve aramadan gizlenmemiş türler. @return list<int> */
    private function searchableTypes(string $locale): array
    {
        return app(Types::class)->live()->filter(fn (Type $type) => $type->option('detail') && ! $type->option('hidden') && ! $type->option('noindex') && $type->baseIn($locale) !== '')->keys()->all();
    }

    private function build(string $locale): void
    {
        $deadline = microtime(true) + self::BUILD_SECONDS;

        foreach (self::TYPES as $type => $model) {
            $table = (new $model)->getTable();

            $missing = $this->visible($model, $locale)->whereNotExists(fn (Query $query) => $query->selectRaw('1')->from(self::TABLE)
                ->where('item_type', $type)->where('locale', $locale)
                ->whereColumn('item_id', "$table.id")
                ->whereColumn('item_updated_at', "$table.updated_at"));

            foreach ($missing->orderByDesc('id')->pluck('id')->chunk(50) as $ids) {
                if (microtime(true) > $deadline) {
                    return;
                }

                DB::table(self::TABLE)->upsert(
                    $model::query()->with(['translations', 'blocks'])->findMany($ids)->map(fn (Page|Article|Entry $item) => [
                        'item_type' => $type, 'item_id' => $item->id, 'locale' => $locale,
                        'title' => SearchTerms::fold((string) $item->translate($locale)?->title),
                        'body' => SearchTerms::fold(SearchText::of($item, $locale)),
                        'item_updated_at' => $item->updated_at,
                    ])->all(),
                    ['item_type', 'item_id', 'locale'],
                    ['title', 'body', 'item_updated_at'],
                );
            }
        }
    }

    /** @return list<SearchResult> */
    private function results(Collection $rows, SearchTerms $terms, string $locale): array
    {
        $items = collect(self::TYPES)->map(fn (string $model, string $type) => $model::query()
            ->with(['translations', 'blocks', ...$model::ADDRESS])->findMany($rows->where('item_type', $type)->pluck('item_id'))->keyBy('id'));

        return $rows->map(function (object $row) use ($items, $terms, $locale) {
            $item = $items[$row->item_type][$row->item_id] ?? null;
            $url = $item === null ? null : $this->urls->for($item, $locale);

            return $url === null ? null : new SearchResult(
                title: $terms->excerpt((string) $item->translate($locale)?->title, 60),
                url: $url,
                excerpt: $terms->excerpt(SearchText::of($item, $locale)),
                type: match (true) {
                    $item instanceof Article => $item->typeEnum()->publicLabel(),
                    $item instanceof Entry => $item->type->listTitle($locale),
                    default => __('site.search.page'),
                },
                date: $item instanceof Article ? SiteTime::local($item->publish_start_date) : null,
            );
        })->filter()->values()->all();
    }
}
