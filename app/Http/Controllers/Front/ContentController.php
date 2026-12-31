<?php

namespace App\Http\Controllers\Front;

use App\Design\SiteDesign;
use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Form;
use App\Models\Page;
use App\Settings\Settings;
use App\Support\ContentResolver;
use App\Support\RedirectResolver;
use App\Support\Seo;
use App\Support\SitePath;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContentController
{
    public function __construct(
        private readonly ContentResolver $content,
        private readonly RedirectResolver $redirects,
        private readonly SiteDesign $design,
        private readonly Settings $settings,
    ) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $requested = rawurldecode($request->getPathInfo());
        $path = SitePath::normalize($requested) ?? abort(404);

        // 404 sayfası da istenen dilde görünsün.
        [$locale] = $this->content->splitLocale($path);
        app()->setLocale($locale);

        abort_if(SitePath::isReserved($path), 404);

        if ($resolution = $this->content->resolve($path)) {
            // Eski adres, sondaki "/" ve taşınan haber tabanı tek adımda güncel adrese gider.
            if ($requested !== $resolution->path) {
                return $this->permanentRedirect($request, $resolution->path);
            }

            return $this->show($request, $resolution->item, $resolution->path);
        }

        if ($target = $this->redirects->target($path)) {
            // Hedef, sonradan adresi değişen bir kayıtsa ikinci bir 301 oluşmasın.
            return $this->permanentRedirect($request, $this->content->resolve($target)?->path ?? $target);
        }

        if ($moved = $this->content->resolveMoved($path)) {
            return $this->permanentRedirect($request, $moved->path);
        }

        abort(404);
    }

    /** Seçilen form; iletişim sayfasında seçim yoksa ilk form. */
    public static function form(Page $page): ?Form
    {
        $forms = Form::query()->where('published', true);

        return $page->form_id ? $forms->find($page->form_id)
            : ($page->templateEnum() === PageTemplate::Contact ? $forms->orderBy('id')->first() : null);
    }

    private function permanentRedirect(Request $request, string $path): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect()->to($path.($query ? '?'.$query : ''), 301);
    }

    private function show(Request $request, Page|Article $item, string $path): View
    {
        $alternates = $this->content->alternates($item);

        if ($item instanceof Article) {
            return view('site.article', [
                'item' => $item,
                'seo' => Seo::forItem($item, $path, $alternates),
                'alternates' => $alternates,
            ]);
        }

        $template = $item->templateEnum();
        $articles = null;
        $category = null;

        if ($template === PageTemplate::News) {
            $category = $request->query('kategori');

            // Tanımsız kategori boş liste yerine 404 verir.
            abort_unless($category === null || (is_string($category) && isset($this->design->categories()[$category])), 404);

            $articles = Article::query()->publicListing()
                ->when($category, fn ($query) => $query->where('category', $category))
                ->paginate($this->settings->get('icerik.news_per_page'))
                ->withPath($path)
                ->appends(array_filter(['kategori' => $category]));

            // Var olmayan sayfa numarası boş liste yerine 404 verir.
            abort_if($articles->currentPage() > 1 && $articles->isEmpty(), 404);
        }

        return view('site.'.$template->value, [
            'item' => $item,
            'articles' => $articles,
            'form' => self::form($item),
            'seo' => Seo::forItem($item, $path, $alternates, $articles?->currentPage() ?? 1, $category),
            'alternates' => $alternates,
        ]);
    }
}
