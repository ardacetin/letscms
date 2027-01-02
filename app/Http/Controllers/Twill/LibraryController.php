<?php

namespace App\Http\Controllers\Twill;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Library\Look;
use App\Library\Sample;
use App\Models\DesignPreset;
use App\Panel\EditGuard;
use App\Settings\Publisher;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Site\Site;
use App\Support\PreviewResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Görünüm > Tasarım kütüphanesi. Örnekler sitedeki bileşenlerin kendisidir.
 * Kütüphaneye bakmak siteyi değiştirmez; seçim Tema ayarları üzerinden yayımlanır.
 */
class LibraryController
{
    /** Kütüphanenin 43 seçeneği dışındaki ortak içerik blokları. */
    private const BLOCKS = [
        'richtext' => ['name' => 'Zengin metin', 'description' => 'Başlık, liste ve bağlantı içeren uzun metin. Satır uzunluğu okunabilir sınırda kalır.'],
        'textimage' => ['name' => 'Metin ve görsel', 'description' => 'Metin ile görsel veya video yan yana. Görselin yeri panelden sağa veya sola alınır.'],
        'servicecards' => ['name' => 'Hizmet kartları', 'description' => 'Görselli kart ızgarası veya satır listesi.'],
        'calltoaction' => ['name' => 'Çağrı alanı', 'description' => 'Vurgu renginde tek bir çağrı ve düğme.'],
    ];

    public function __construct(private readonly DesignRegistry $registry, private readonly Site $site) {}

    public function index(): View
    {
        return view('library.index', $this->shared());
    }

    public function show(string $id): View
    {
        $items = $this->items();
        abort_unless(isset($items[$id]), 404);

        return view('library.show', $this->shared() + [
            'id' => $id,
            'item' => $items[$id],
            // Sitede açık olmayan servis, örnekte görünse de sitede görünmez.
            'missing' => array_filter(['search', 'newsletter', 'donation'], fn (string $service) => in_array($service, $items[$id]['fields'] ?? [], true)
                && app(SiteDesign::class)->service($service) === null),
        ]);
    }

    public function builder(): View
    {
        return view('library.builder', $this->shared() + [
            'presets' => array_map(function (Look $look) {
                $values = $look->values();

                return [
                    'header' => $values['header'], 'hero' => $values['hero_default'], 'card' => $values['card_default'], 'footer' => $values['footer'],
                    'open' => [...$values['hero_allowed'], ...$values['card_allowed']],
                ];
            }, Look::all()),
        ]);
    }

    /** Tek bileşen veya bütün ana sayfa. Dışarıya istek ve form göndermez. */
    public function preview(Request $request): Response
    {
        $look = Look::find($request->query('kimlik', Look::CURRENT));
        $state = $request->query('durum', 'normal');
        abort_unless(is_string($state) && isset(Sample::STATES[$state]), 404);

        $id = $request->query('id');
        $chosen = $this->chosen($request);
        $family = null;

        if ($id !== null) {
            $item = (is_string($id) ? $this->items()[$id] ?? null : null) ?? abort(404);
            $family = $item['family'];

            if ($family !== 'block') {
                $chosen[$family] = $id;
            }

            // Saydam menü ancak görselli bir açılışın üzerinde anlam kazanır.
            if ($id === 'header-transparent') {
                $chosen['hero'] = 'hero-fullbleed';
            }
        }

        $design = $look->design($chosen, $state !== 'hizmet-yok', $request->query('renk') !== 'site');
        // Haber verisi ve görünümler, sitede olduğu gibi tek bir SiteDesign kullanır.
        app()->instance(SiteDesign::class, $design);

        // Kurgusal kimlikler bu kurulumun siteye özel görünümlerini görmez.
        if ($look->isFictional()) {
            view()->getFinder()->setPaths([resource_path('views')]);
            view()->flushFinderCache();
        }

        app()->setLocale('tr');
        $sample = new Sample($look, $design, $state);
        $heroId = $design->default(Family::Hero);
        $hero = $sample->hero($heroId);

        return PreviewResponse::restrict(response()->view('library.preview', [
            'title' => $id === null ? $look->name : $item['name'],
            'design' => $design,
            'styles' => $look->isFictional() ? 'tasarim-kutuphanesi/onizleme.css' : $this->site->themeEntry(),
            'site' => $sample->chrome(),
            'overlay' => $this->registry->find(Family::Hero, $heroId)['overlay'] && $hero->image !== null,
            'parts' => match ($family) {
                null => ['header', 'hero', 'news', 'textimage', 'calltoaction', 'footer'],
                'header' => ['header', 'hero', 'news'],
                'footer' => ['textimage', 'footer'],
                'hero' => ['hero'],
                'card' => ['news'],
                'block' => [$id],
            },
            'hero' => $hero,
            'heroView' => $design->view(Family::Hero),
            'cardView' => $design->view(Family::Card),
            'articles' => $sample->articles(6),
            'blocks' => array_map($sample->block(...), array_combine(array_keys(self::BLOCKS), array_keys(self::BLOCKS))),
        ]));
    }

    public function image(string $file): BinaryFileResponse
    {
        $path = resource_path("library/gorseller/$file.webp");
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=86400']);
    }

    /** "Taslak olarak kaydet": seçimi adlandırıp yeniden kullanmak üzere saklar. */
    public function storePreset(Request $request): RedirectResponse
    {
        $name = $request->validate(['ad' => ['required', 'string', 'max:80']], attributes: ['ad' => __('Ayar grubunun adı')])['ad'];
        $preset = DesignPreset::query()->updateOrCreate(['name' => $name], [
            'content' => $this->selection($request),
            'user_name' => $request->user('twill_users')->name,
        ]);

        return redirect()->route('twill.kutuphane.builder', ['kimlik' => 'grup-'.$preset->id])
            ->with('durum', __($preset->wasRecentlyCreated ? '":name" kaydedildi. Site değişmedi.' : '":name" güncellendi. Site değişmedi.', ['name' => $name]));
    }

    public function destroyPreset(DesignPreset $preset): RedirectResponse
    {
        $preset->delete();

        return redirect()->route('twill.kutuphane.builder')->with('durum', __('":name" silindi. Bu gruptan uygulanmış ayarlar yerinde kaldı.', ['name' => $preset->name]));
    }

    /** "Uygula ve yayınla" siteyi hemen değiştirir; "Taslağa uygula" yalnızca Tema ayarları taslağına yazar. */
    public function apply(Request $request, Publisher $publisher, Settings $settings): RedirectResponse
    {
        return EditGuard::exclusive('ayar:gorunum', function () use ($request, $publisher, $settings) {
            $settings->reload();

            return ($conflict = EditGuard::conflict('ayar:gorunum')) === null
                ? $this->applyNow($request, $publisher)
                : redirect()->route('twill.kutuphane.builder')->withErrors(['kimlik' => $conflict]);
        });
    }

    private function applyNow(Request $request, Publisher $publisher): RedirectResponse
    {
        $publish = $request->boolean('yayinla');
        abort_if($publish && ! $request->user('twill_users')->can('panel', [PanelArea::Appearance, PanelAction::Publish]), 403);

        $publisher->saveDraft('gorunum', $this->selection($request), 'uygula');
        EditGuard::touch('ayar:gorunum');

        if ($publish && $publisher->problems(['gorunum']) === []) {
            $publisher->publish(['gorunum']);

            return redirect()->route('twill.kutuphane.builder')->with('durum', __('Yayımlandı. Site yeni ayarlarla açılıyor.'));
        }

        return redirect()->route('twill.ayar.yayin', 'gorunum')->with('durum', __('Seçim tema taslağına uygulandı. Site, siz yayımlayana kadar değişmez.'));
    }

    /** İstekteki seçim, bölümün kendi doğrulamasından geçmiş hâliyle. */
    private function selection(Request $request): array
    {
        $request->validate([
            'kimlik' => ['required', 'string'], 'renk' => ['nullable', Rule::in(['site', 'gorunum'])],
            'acik' => ['nullable', 'array'], 'acik.*' => [Rule::in(array_keys($this->registry->all()))],
        ]);

        $values = Look::find($request->input('kimlik'))->values($this->chosen($request), $request->input('acik', []), $request->input('renk') !== 'site');
        $section = app(SectionRegistry::class)->find('gorunum');
        $section->validator($values)->validate();

        return $section->complete($values);
    }

    /** Yalnızca kayıt listesindeki kimlikler; bilinmeyen değer 404 verir. */
    private function chosen(Request $request): array
    {
        $chosen = [];

        foreach (Family::cases() as $family) {
            if (($id = $request->input($family->value)) !== null) {
                abort_unless(is_string($id) && $this->registry->find($family, $id), 404);
                $chosen[$family->value] = $id;
            }
        }

        return $chosen;
    }

    private function items(): array
    {
        return $this->registry->all() + array_map(fn (array $block) => ['name' => __($block['name']), 'description' => __($block['description']), 'family' => 'block'], self::BLOCKS);
    }

    private function shared(): array
    {
        return [
            'items' => $this->items(),
            'families' => array_column(array_map(fn (Family $family) => [$family->value, $family->label()], Family::cases()), 1, 0) + ['block' => __('Diğer bloklar')],
            'looks' => Look::all(),
            'states' => Sample::STATES,
            'sketches' => require resource_path('library/semalar.php'),
            'labels' => array_map(__(...), config('designs.field_labels')),
        ];
    }
}
