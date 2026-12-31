{{-- Panel önizlemesi: sayfanın kendi düzenini kaydedilmemiş veriyle gösterir. --}}
@include('site.'.$item->templateEnum()->value, [
    'articles' => $item->templateEnum() === App\Enums\PageTemplate::News
        ? App\Models\Article::query()->publicListing()->paginate(app(App\Settings\Settings::class)->get('icerik.news_per_page'))
        : null,
    'form' => App\Http\Controllers\Front\ContentController::form($item),
])
