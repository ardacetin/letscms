{{-- Panel önizlemesi: sayfanın kendi düzenini kaydedilmemiş veriyle gösterir. --}}
@include('site.'.$item->templateEnum()->value, [
    'articles' => $item->templateEnum() === App\Enums\PageTemplate::News
        ? App\Models\Article::query()->publicListing()->paginate(config('site.news_per_page'))
        : null,
])
