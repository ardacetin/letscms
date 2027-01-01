<?php

namespace App\Http\Controllers\Twill;

use App\Http\Requests\Twill\RedirectRequest;
use App\Models\MissingPage;
use App\Models\Page;
use App\Repositories\RedirectRepository;
use App\Settings\Settings;
use App\Support\MissingPages;
use App\Support\SitePath;
use App\Support\SiteUrls;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Bulunamayan adresler ve onları doğru sayfaya yönlendirme. */
class MissingPageController
{
    public function index(Request $request, Settings $settings, SiteUrls $urls): View
    {
        $often = $request->query('sirala') === 'cok';
        $locale = config('site.default_locale');

        return view('panel.missing', [
            'entries' => MissingPage::query()->orderByDesc($often ? 'hits' : 'last_seen_at')->orderByDesc('id')->paginate(50)->withQueryString(),
            'often' => $often,
            'open' => $settings->live('seo')['missing_pages'],
            'days' => MissingPages::DAYS,
            'pages' => Page::query()->published()->with('translations', 'slugs')->orderBy('id')->limit(500)->get()
                ->mapWithKeys(fn (Page $page) => [(string) $urls->for($page, $locale) => $page->title])->filter(fn (string $title, string $path) => $path !== '')->all(),
        ]);
    }

    /** Yönlendirme formunun kuralları burada da geçerlidir. */
    public function redirect(Request $request, int $missing, RedirectRepository $redirects): RedirectResponse
    {
        $entry = MissingPage::query()->findOrFail($missing);
        $data = ['from_path' => $entry->path, 'to_path' => SitePath::normalize($request->string('hedef')->toString()) ?? $request->input('hedef')];
        $rules = RedirectRequest::create('/', 'POST', $data);
        Validator::make($data, $rules->rulesForCreate(), $rules->messages(), ['from_path' => __('Eski adres'), 'to_path' => __('Yeni adres')])->validate();

        $redirect = $redirects->create($data + ['published' => true]);
        activity()->performedOn($redirect)->log('created');
        $entry->delete();

        return back()->with('durum', __(':from artık :to adresine gidiyor.', ['from' => $data['from_path'], 'to' => $data['to_path']]));
    }

    public function destroy(int $missing): RedirectResponse
    {
        MissingPage::query()->whereKey($missing)->delete();

        return back()->with('durum', __('Kayıt silindi.'));
    }

    public function clear(): RedirectResponse
    {
        MissingPage::query()->delete();

        return redirect()->route('twill.bulunamayanlar.index')->with('durum', __('Liste temizlendi.'));
    }
}
