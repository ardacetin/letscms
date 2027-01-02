<?php

namespace App\Http\Controllers\Twill;

use App\Panel\EditGuard;
use App\Settings\Package;
use App\Settings\Publisher;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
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
        $versions = array_map(fn (string $key) => EditGuard::version("ayar:$key"), array_combine($keys = array_keys($result['sections']), $keys));
        $request->session()->put(self::PENDING, ['json' => $json, 'versions' => $versions]);

        return view('panel.package', ['result' => $result, 'titles' => array_map(fn ($section) => $section->title(), $sections->all())]);
    }

    public function import(Request $request, Publisher $publisher, Settings $settings, SectionRegistry $sections): RedirectResponse
    {
        return EditGuard::exclusive(array_map(fn (string $key) => "ayar:$key", array_keys($sections->all())), function () use ($request, $publisher, $settings) {
            $settings->reload();

            return $this->importNow($request, $publisher);
        });
    }

    private function importNow(Request $request, Publisher $publisher): RedirectResponse
    {
        $pending = $request->session()->pull(self::PENDING);
        abort_if($pending === null, 419);

        $chosen = (array) $request->input('bolumler');
        $sections = array_intersect_key($this->package->inspect($pending['json'])['sections'], array_flip(array_filter($chosen, 'is_string')));

        foreach ($sections as $key => $section) {
            if (EditGuard::version("ayar:$key") !== ($pending['versions'][$key] ?? null)) {
                return redirect()->route('twill.paket.index')->withErrors(['paket' => __('Siz değişiklikleri incelerken ayarlar değişti. Hiçbir şey uygulanmadı; paketi yeniden yükleyin.')]);
            }
        }

        foreach ($sections as $key => $section) {
            $publisher->saveDraft($key, $section['content'], 'ice-aktar');
            EditGuard::touch("ayar:$key");
        }

        return $sections === []
            ? redirect()->route('twill.paket.index')->withErrors(['paket' => __('Hiçbir bölüm seçilmedi; paketi yeniden yükleyin.')])
            : redirect()->route('twill.dashboard')->with('durum', __(':sections bölümün taslağı oluşturuldu. Site değişmedi; her bölümü yayın ekranından yayımlayın.', ['sections' => count($sections)]));
    }
}
