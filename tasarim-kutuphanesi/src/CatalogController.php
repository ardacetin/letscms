<?php

namespace Katalog;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Site\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View as ViewFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CatalogController
{
    /** Kütüphanenin 43 seçeneği dışındaki ortak içerik blokları. */
    private const BLOCKS = [
        'richtext' => ['name' => 'Zengin metin', 'description' => 'Başlık, liste ve bağlantı içeren uzun metin. Satır uzunluğu okunabilir sınırda kalır.'],
        'textimage' => ['name' => 'Metin ve görsel', 'description' => 'Metin ile görsel yan yana. Görselin yeri panelden sağa veya sola alınır.'],
        'servicecards' => ['name' => 'Hizmet kartları', 'description' => 'Görselli kart ızgarası veya satır listesi.'],
        'calltoaction' => ['name' => 'Çağrı alanı', 'description' => 'Vurgu renginde tek bir çağrı ve düğme.'],
    ];

    public function __construct(private readonly DesignRegistry $registry, private readonly Site $site) {}

    public function index(): View
    {
        return view('katalog::liste', $this->shared());
    }

    public function show(string $id): View
    {
        $items = $this->items();
        abort_unless(isset($items[$id]), 404);

        return view('katalog::secenek', $this->shared() + ['id' => $id, 'item' => $items[$id]]);
    }

    public function builder(): View
    {
        return view('katalog::sayfa', $this->shared() + [
            'siteFile' => 'resources/sites/'.$this->site->key().'/site.json',
            'presets' => array_map(fn (Identity $identity) => $identity->design()->toArray(), Identity::all()),
        ]);
    }

    /** Tek bileşen veya bütün ana sayfa. Dışarıya istek ve form göndermez. */
    public function preview(Request $request): Response
    {
        $identity = Identity::find($request->query('kimlik'));
        $state = $request->query('durum', 'normal');
        abort_unless(isset(Sample::STATES[$state]), 404);

        $id = $request->query('id');
        $chosen = $this->chosen($request);
        $family = null;

        if ($id !== null) {
            $item = $this->items()[$id] ?? abort(404);
            $family = $item['family'];

            if ($family !== 'block') {
                $chosen[$family] = $id;
            }

            // Saydam menü ancak görselli bir açılışın üzerinde anlam kazanır.
            if ($id === 'header-transparent') {
                $chosen['hero'] = 'hero-fullbleed';
            }
        }

        $design = $identity->design($chosen, services: $state !== 'hizmet-yok');
        // Haber verisi ve görünümler, sitede olduğu gibi tek bir SiteDesign kullanır.
        app()->instance(SiteDesign::class, $design);

        // Kurmaca kimlikler bu kurulumun siteye özel görünümlerini görmez.
        ViewFactory::getFinder()->setPaths($identity->isCurrentSite() ? config('view.paths') : [resource_path('views')]);
        ViewFactory::flushFinderCache();

        app()->setLocale('tr');
        $sample = new Sample($identity, $design, $state);
        $heroId = $design->default(Family::Hero);
        $hero = $sample->hero($heroId);

        return response()->view('katalog::onizleme', [
            'title' => $id === null ? $identity->name : $item['name'],
            'design' => $design,
            'styles' => $identity->isCurrentSite() ? $this->site->themeEntry() : 'tasarim-kutuphanesi/css/onizleme.css',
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
        ])->header('Content-Security-Policy', "form-action 'none'; frame-ancestors 'self'");
    }

    /** "Tema ayarlarını kopyala": sitenin okuduğu SiteDesign denetiminden geçmiş çıktı. */
    public function settings(Request $request): JsonResponse
    {
        $open = $request->query('acik');
        $design = Identity::find($request->query('kimlik'))
            ->design($this->chosen($request), is_string($open) ? array_filter(explode(',', $open)) : null);

        return response()->json(
            ['design' => $design->toArray()],
            options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION,
        );
    }

    public function image(string $file): BinaryFileResponse
    {
        $path = dirname(__DIR__).'/gorseller/'.$file;
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'public, max-age=86400']);
    }

    /** Yalnızca kayıt listesindeki kimlikler; bilinmeyen değer 404 verir. */
    private function chosen(Request $request): array
    {
        $chosen = [];

        foreach (Family::cases() as $family) {
            if (($id = $request->query($family->value)) !== null) {
                abort_unless(is_string($id) && $this->registry->find($family, $id), 404);
                $chosen[$family->value] = $id;
            }
        }

        return $chosen;
    }

    private function items(): array
    {
        return $this->registry->all() + array_map(fn (array $block) => $block + ['family' => 'block'], self::BLOCKS);
    }

    private function shared(): array
    {
        return [
            'items' => $this->items(),
            'families' => array_column(array_map(fn (Family $family) => [$family->value, $family->label()], Family::cases()), 1, 0) + ['block' => 'Diğer bloklar'],
            'identities' => Identity::all(),
            'states' => Sample::STATES,
            'sketches' => require dirname(__DIR__).'/semalar.php',
            'labels' => config('designs.field_labels'),
        ];
    }
}
