<?php

namespace Tests\Feature;

use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\SiteSetting;
use App\Providers\AppServiceProvider;
use App\Site\DemoContent;
use Dom\HTMLDocument;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Katalog\CatalogServiceProvider;
use Katalog\Identity;
use Katalog\Sample;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\TestCase;

/** Yerel tasarım kataloğu: tasarim-kutuphanesi/ dizini. */
class CatalogTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;

    private const PATH = '/tasarim-kutuphanesi';

    private function openCatalog(): void
    {
        $this->app->register(CatalogServiceProvider::class);
        $this->app['router']->getRoutes()->refreshNameLookups();
        $this->moveCatalogRoutesFirst();
    }

    /** Uygulama açıldıktan sonra kaydolan rotalar, sayfa adresini yakalayan rotanın önüne geçer. */
    private function moveCatalogRoutesFirst(): void
    {
        $router = $this->app['router'];
        $routes = collect($router->getRoutes()->getRoutes())->partition(fn ($route) => str_starts_with($route->uri(), 'tasarim-kutuphanesi'));
        $collection = new RouteCollection;
        $routes->flatten()->each(fn ($route) => $collection->add($route));
        $router->setRoutes($collection);
    }

    public function test_catalog_is_registered_only_in_local_development(): void
    {
        foreach (['production' => false, 'staging' => false, 'testing' => false, 'local' => true] as $environment => $registered) {
            $this->refreshApplication();
            $this->app['env'] = $environment;
            (new AppServiceProvider($this->app))->register();

            $this->assertSame($registered, $this->app->providerIsLoaded(CatalogServiceProvider::class), $environment);
        }
    }

    public function test_catalog_addresses_do_not_exist_outside_local(): void
    {
        foreach (['', '/sayfa', '/onizleme', '/ayar', '/hero-text', '/gorsel/fener.jpg'] as $path) {
            $this->get(self::PATH.$path)->assertNotFound();
        }
    }

    public function test_list_detail_and_builder_open(): void
    {
        $this->openCatalog();

        $list = $this->get(self::PATH)->assertOk()->getContent();
        $this->assertSame(47, substr_count($list, 'data-oge'));

        foreach (array_keys(config('designs.items')) as $id) {
            $this->get(self::PATH.'/'.$id)->assertOk()->assertSee(config("designs.items.$id.name"));
        }

        $this->get(self::PATH.'/sayfa')->assertOk()->assertSee('Tema ayarlarını kopyala');
        $this->get(self::PATH.'/hero-yok')->assertNotFound();
        $this->get(self::PATH.'/onizleme?id=hero-yok')->assertNotFound();
        $this->get(self::PATH.'/onizleme?hero=../../layouts/site')->assertNotFound();
        $this->get(self::PATH.'/onizleme?kimlik=yok')->assertNotFound();
        $this->get(self::PATH.'/gorsel/fener.jpg')->assertOk();
    }

    public static function identities(): array
    {
        return ['ajans' => ['dalgakiran'], 'yayın' => ['korfez-gunlugu'], 'bu site' => ['site']];
    }

    #[DataProvider('identities')]
    public function test_every_design_renders_with_sample_data_in_every_state(string $identity): void
    {
        $this->openCatalog();
        Http::preventStrayRequests();
        $before = DB::table('twill_blocks')->count();
        $ids = [...array_keys(config('designs.items')), 'richtext', 'textimage', 'servicecards', 'calltoaction'];

        foreach ($ids as $id) {
            foreach (array_keys(Sample::STATES) as $state) {
                $response = $this->get(self::PATH."/onizleme?id=$id&kimlik=$identity&durum=$state");
                $this->assertSame(200, $response->status(), "$id / $state ".$response->exception?->getMessage());
                $this->assertStringContainsString("form-action 'none'", $response->headers->get('Content-Security-Policy'));
                $html = $response->getContent();

                if ($state === 'gorselsiz') {
                    $this->assertStringNotContainsString('<img', $html, "$id: görselsiz");
                } elseif ($state === 'hizmet-yok') {
                    $this->assertStringNotContainsString('<form', $html, "$id: hizmet bağlı değil");
                } elseif ($state === 'haber-yok' && str_starts_with($id, 'card-')) {
                    $this->assertStringNotContainsString('<article', $html, $id);
                }
            }
        }

        $this->assertSame($before, DB::table('twill_blocks')->count());
    }

    public function test_fictional_identity_never_loads_the_views_or_styles_of_the_site(): void
    {
        $this->useSite('birinci', views: ['components/designs/card/stacked.blade.php' => '<p>ozel-kart</p>']);
        $this->openCatalog();

        $this->get(self::PATH.'/onizleme?id=card-stacked&kimlik=site')->assertOk()->assertSee('ozel-kart');
        $this->get(self::PATH.'/onizleme?id=card-stacked&kimlik=dalgakiran')->assertOk()->assertDontSee('ozel-kart');
    }

    public function test_copied_settings_hold_only_known_values_and_are_read_without_errors(): void
    {
        $this->openCatalog();
        $query = '/ayar?kimlik=korfez-gunlugu&header=header-mega&hero=hero-event&card=card-author&acik=hero-text,card-text,yok,../x';
        $settings = $this->get(self::PATH.$query)->assertOk()->json('design');

        $this->assertSame('header-mega', $settings['header']);
        $this->assertSame(['default' => 'hero-event', 'allowed' => ['hero-text', 'hero-event']], $settings['hero']);
        $this->assertSame(['default' => 'card-author', 'allowed' => ['card-author', 'card-text']], $settings['card']);

        $design = $this->useDesign($settings);
        $this->assertSame([], $design->errors());
        $this->assertSame($settings, $design->toArray());
        $this->get(self::PATH.'/ayar?header=yok')->assertNotFound();
    }

    /** Kopyalanan ayar gerçek siteye kaydedilince ana sayfa önizlemeyle aynı çıkar. */
    #[DataProvider('homePages')]
    public function test_saved_settings_reproduce_the_preview_on_the_real_page(string $key, array $chosen): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $this->openCatalog();
        $query = http_build_query(['kimlik' => $key] + $chosen);
        $preview = $this->get(self::PATH."/onizleme?$query")->assertOk()->getContent();
        $settings = $this->get(self::PATH."/ayar?$query")->assertOk()->json('design');

        $identity = Identity::find($key);
        $this->useSite('ornek', ['design' => $settings, 'services' => $identity->services, 'categories' => $identity->categories]);

        $sample = require base_path('tasarim-kutuphanesi/ornek.php');
        $sample['settings'] = array_map(fn (string $text) => ['tr' => $text], $identity->texts) + $sample['settings'];
        $sample['pages']['home']['blocks'] = [
            $sample['heroes'][app(SiteDesign::class)->default(Family::Hero)],
            ['type' => 'latestnews', 'content' => ['title' => ['tr' => 'Son haberler'], 'count' => 6]],
            $sample['blocks']['textimage'],
            $sample['blocks']['calltoaction'],
        ];
        app(DemoContent::class)->load($sample, base_path('tasarim-kutuphanesi/gorseller'));
        SiteSetting::query()->firstOrFail()->update(['name' => $identity->name]);

        $real = $this->get('/')->assertOk()->getContent();

        $this->assertSame($this->outline($preview), $this->outline($real));
        $this->assertStringContainsString(app(SiteDesign::class)->css(), $preview);
        $this->assertStringContainsString(app(SiteDesign::class)->css(), $real);
    }

    public static function homePages(): array
    {
        return [
            'ajans' => ['dalgakiran', []],
            'yayın' => ['korfez-gunlugu', []],
            'elle seçilmiş' => ['korfez-gunlugu', ['header' => 'header-mega', 'hero' => 'hero-event', 'card' => 'card-author', 'footer' => 'footer-hours']],
            'görsel üstü menü' => ['dalgakiran', ['header' => 'header-transparent', 'hero' => 'hero-fullbleed', 'card' => 'card-cover', 'footer' => 'footer-donation']],
        ];
    }

    /** Gövdedeki her öğenin etiketi, sınıfları ve kendi metni. */
    private function outline(string $html): array
    {
        $outline = [];

        foreach (HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll('body, body *') as $element) {
            $text = '';

            foreach ($element->childNodes as $node) {
                $text .= $node->nodeType === XML_TEXT_NODE ? $node->nodeValue : '';
            }

            $outline[] = trim(strtolower($element->tagName).' '.preg_replace('/\s+/', ' ', $element->getAttribute('class').' | '.trim($text)));
        }

        return $outline;
    }
}
