<?php

namespace App\Http\Controllers\Twill;

use App\Panel\EditGuard;
use App\Settings\Package;
use App\Settings\Publisher;
use App\Settings\SectionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ayar paketi: indir, incele, onayla. Onay yalnızca taslak oluşturur. */
class PackageController
{
    private const PENDING = 'ayar-paketi';

    public function __construct(private readonly Package $package) {}

    public function index(): View
    {
        return view('panel.package', ['result' => null, 'titles' => []]);
    }

    public function export(): StreamedResponse
    {
        $json = json_encode($this->package->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(fn () => print ($json."\n"), 'ayar-paketi-'.now()->toDateString().'.json', ['Content-Type' => 'application/json']);
    }

    public function inspect(Request $request, SectionRegistry $sections): View
    {
        $request->validate(['paket' => ['required', 'file', 'max:512']], attributes: ['paket' => __('Paket dosyası')]);
        $json = (string) $request->file('paket')->get();
        $result = $this->package->inspect($json);
        $request->session()->put(self::PENDING, $json);

        return view('panel.package', ['result' => $result, 'titles' => array_map(fn ($section) => $section->title(), $sections->all())]);
    }

    public function import(Request $request, Publisher $publisher): RedirectResponse
    {
        $json = $request->session()->pull(self::PENDING);
        abort_if($json === null, 419);

        $chosen = (array) $request->input('bolumler');
        $sections = array_intersect_key($this->package->inspect($json)['sections'], array_flip(array_filter($chosen, 'is_string')));

        foreach ($sections as $key => $section) {
            $publisher->saveDraft($key, $section['content'], 'ice-aktar');
            EditGuard::touch("ayar:$key");
        }

        return $sections === []
            ? redirect()->route('twill.paket.index')->withErrors(['paket' => __('Hiçbir bölüm seçilmedi; paketi yeniden yükleyin.')])
            : redirect()->route('twill.dashboard')->with('durum', __(':sections bölümün taslağı oluşturuldu. Site değişmedi; her bölümü yayın ekranından yayımlayın.', ['sections' => count($sections)]));
    }
}
