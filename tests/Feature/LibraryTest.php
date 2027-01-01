<?php

namespace Tests\Feature;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Library\Look;
use App\Library\Sample;
use App\Models\DesignPreset;
use App\Settings\Publisher;
use App\Settings\Sections\Appearance;
use App\Settings\Settings;
use App\Site\DemoContent;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Görünüm > Tasarım kütüphanesi. */
class LibraryTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;
    use ManagesSettings;

    private const PATH = '/admin/tasarim-kutuphanesi';

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin(), 'twill_users');
    }

    public function test_library_is_closed_to_the_public_and_to_the_editor(): void
    {
        foreach (['', '/sayfa', '/onizleme', '/hero-text', '/gorsel/fener.webp'] as $path) {
            $this->get(self::PATH.$path)->assertRedirect('/admin/login');
            $this->get('/tasarim-kutuphanesi'.$path)->assertNotFound();
        }

        $this->actingAs($this->editor(), 'twill_users');

        foreach (['', '/sayfa', '/onizleme', '/gorsel/fener.webp'] as $path) {
            $this->get(self::PATH.$path)->assertForbidden();
        }

        $this->post(self::PATH.'/uygula', ['kimlik' => 'ferah'])->assertForbidden();
        $this->post(self::PATH.'/ayar-grubu', ['kimlik' => 'ferah', 'ad' => 'X'])->assertForbidden();
    }

    public function test_production_offers_the_library_without_fictional_identities(): void
    {
        $this->asAdmin();
        $this->get(self::PATH.'/sayfa')->assertOk()->assertSee('kurgu-dalgakiran');

        $this->app['env'] = 'production';
        $this->get(self::PATH.'/sayfa')->assertOk()->assertSee('Hazır ön ayarlar')->assertDontSee('kurgu-');
        $this->get(self::PATH.'/onizleme?kimlik=kurgu-dalgakiran')->assertNotFound();
    }

    public function test_list_detail_and_builder_open(): void
    {
        $this->asAdmin();
        $list = $this->get(self::PATH)->assertOk()->getContent();
        $this->assertSame(47, substr_count($list, 'data-oge'));

        foreach (array_keys(config('designs.items')) as $id) {
            $this->get(self::PATH.'/'.$id)->assertOk()->assertSee(config("designs.items.$id.name"));
        }

        $this->get(self::PATH.'/sayfa')->assertOk()->assertSeeInOrder(['Uygula ve yayınla', 'Taslağa uygula', 'Taslak olarak kaydet']);
        $this->get(self::PATH.'/hero-yok')->assertNotFound();
        $this->get(self::PATH.'/onizleme?id=hero-yok')->assertNotFound();
        $this->get(self::PATH.'/onizleme?hero=../../layouts/site')->assertNotFound();
        $this->get(self::PATH.'/onizleme?kimlik=yok')->assertNotFound();
        $this->get(self::PATH.'/gorsel/fener.webp')->assertOk();
        $this->get(self::PATH.'/header-search')->assertSee('Sitenizde görünmesi için');
    }

    public static function looks(): array
    {
        return ['ajans' => ['kurgu-dalgakiran'], 'yayın' => ['kurgu-korfez-gunlugu'], 'bu site' => ['site'], 'ön ayar' => ['sakin-kurum']];
    }

    #[DataProvider('looks')]
    public function test_every_design_renders_with_sample_data_in_every_state(string $look): void
    {
        $this->asAdmin();
        Http::preventStrayRequests();
        $before = DB::table('twill_blocks')->count();
        $ids = [...array_keys(config('designs.items')), 'richtext', 'textimage', 'servicecards', 'calltoaction'];

        foreach ($ids as $id) {
            foreach (array_keys(Sample::STATES) as $state) {
                $response = $this->get(self::PATH."/onizleme?id=$id&kimlik=$look&durum=$state");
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

    public function test_fictional_identity_never_loads_the_views_of_the_site(): void
    {
        $this->useSite('birinci', views: ['components/designs/card/stacked.blade.php' => '<p>ozel-kart</p>']);
        $this->asAdmin();

        $this->get(self::PATH.'/onizleme?id=card-stacked&kimlik=site')->assertOk()->assertSee('ozel-kart');
        $this->get(self::PATH.'/onizleme?id=card-stacked&kimlik=kurgu-dalgakiran')->assertOk()->assertDontSee('ozel-kart');
    }

    public function test_shared_presets_are_valid_and_readable(): void
    {
        foreach (Look::all() as $key => $look) {
            $values = $look->values();
            $this->assertSame([], app(Appearance::class)->validator($values)->errors()->all(), $key);
            $this->assertSame([], app(Appearance::class)->problems($values, fn () => []), $key);
            $this->assertSame([], $look->design()->errors(), $key);
        }
    }

    /** Uygula > önizle > yayımla > önceki sürüme dön, hepsi panel uçlarından. */
    public function test_selection_becomes_a_draft_then_live_and_can_be_reverted_without_losing_content(): void
    {
        $this->asAdmin();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home', 'blocks' => [$this->block(1, 'hero', ['title' => ['tr' => 'Kıyıda yaşam']])]]);
        $before = $this->outline($this->get('/')->getContent());

        $this->post(self::PATH.'/uygula', ['kimlik' => 'sik-yayin', 'renk' => 'gorunum', 'header' => 'header-mega', 'footer' => 'footer-contact', 'hero' => 'hero-text', 'acik' => ['hero-split']])
            ->assertRedirect('/admin/ayarlar/gorunum/yayin');

        $draft = app(Settings::class)->draft('gorunum');
        $this->assertSame(['header-mega', 'footer-contact', 'hero-text', 'schibsted-grotesk'], [$draft['header'], $draft['footer'], $draft['hero_default'], $draft['font_display']]);
        $this->assertSame(['hero-split', 'hero-text'], $draft['hero_allowed']);
        $this->assertSame($before, $this->outline($this->get('/')->getContent()), 'Taslak siteye sızmamalı.');
        $this->get('/admin/onizleme')->assertOk()->assertSee('#9c1c2e')->assertSee('Kıyıda yaşam');

        $this->get('/admin/ayarlar/gorunum/yayin')->assertOk()->assertSee('Üst menü görünümü')->assertSee(config('designs.items.header-mega.name'));
        $this->post('/admin/ayarlar/gorunum/yayin')->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('#9c1c2e')->assertSee('Kıyıda yaşam');

        $this->post('/admin/ayarlar/gorunum/surum/1')->assertRedirect();
        $this->get('/')->assertSee('#9c1c2e');
        $this->post('/admin/ayarlar/gorunum/yayin')->assertSessionHasNoErrors();
        $this->assertSame($before, $this->outline($this->get('/')->getContent()));
    }

    public function test_apply_and_publish_changes_the_site_in_one_step(): void
    {
        $this->publishSettings('yetkiler', ['publisher_gorunum' => ['gor', 'duzenle']]);
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $choice = ['kimlik' => 'sik-yayin', 'renk' => 'gorunum', 'header' => 'header-mega', 'yayinla' => '1'];

        $this->actingAs($this->editor(), 'twill_users');
        $this->get(self::PATH.'/sayfa')->assertOk()->assertSee('Taslağa uygula')->assertDontSee('Uygula ve yayınla');
        $this->post(self::PATH.'/uygula', $choice)->assertForbidden();
        $this->assertNull(app(Settings::class)->draft('gorunum'));

        $this->asAdmin();
        $this->post(self::PATH.'/uygula', $choice)->assertRedirect(self::PATH.'/sayfa');
        $this->assertSame([], app(Settings::class)->drafts());
        $this->get('/')->assertOk()->assertSee('#9c1c2e');
    }

    public function test_named_group_is_saved_reused_and_deleted(): void
    {
        $this->asAdmin();
        $this->post(self::PATH.'/ayar-grubu', ['ad' => 'Bahar düzeni', 'kimlik' => 'site', 'header' => 'header-mega', 'card' => 'card-author'])->assertRedirect();
        $preset = DesignPreset::query()->sole();

        $this->assertSame('header-mega', $preset->content['header']);
        $this->assertSame([], app(Settings::class)->drafts());
        $this->get(self::PATH.'/sayfa')->assertSee('Bahar düzeni');
        $this->get(self::PATH."/onizleme?kimlik=grup-$preset->id")->assertOk();

        $this->post(self::PATH.'/ayar-grubu', ['ad' => 'Bahar düzeni', 'kimlik' => "grup-$preset->id", 'header' => 'header-inline'])->assertRedirect();
        $this->assertSame('header-inline', DesignPreset::query()->sole()->content['header']);

        $this->post(self::PATH.'/uygula', ['kimlik' => "grup-$preset->id"])->assertRedirect();
        $this->assertSame('card-author', app(Settings::class)->draft('gorunum')['card_default']);
        $this->delete(self::PATH."/ayar-grubu/$preset->id")->assertRedirect();
        $this->assertDatabaseCount('design_presets', 0);
        $this->assertSame('card-author', app(Settings::class)->draft('gorunum')['card_default']);

        $this->post(self::PATH.'/uygula', ['kimlik' => 'yok'])->assertNotFound();
        $this->post(self::PATH.'/uygula', ['kimlik' => 'site', 'header' => 'hero-text'])->assertNotFound();
        $this->post(self::PATH.'/uygula', ['kimlik' => 'site', 'acik' => ['yok']])->assertSessionHasErrors();
    }

    /** Uygulanıp yayımlanan seçim, gerçek ana sayfada önizlemeyle aynı çıkar. */
    #[DataProvider('homePages')]
    public function test_published_selection_reproduces_the_preview_on_the_real_page(string $key, array $chosen): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $this->useSite('ornek');
        $this->asAdmin();
        $preview = $this->get(self::PATH.'/onizleme?'.http_build_query(['kimlik' => $key] + $chosen))->assertOk()->getContent();
        $css = app(SiteDesign::class)->css();
        $look = Look::find($key);

        $this->post(self::PATH.'/uygula', ['kimlik' => $key] + $chosen)->assertRedirect();
        $this->draftSettings('entegrasyonlar', ['search_action' => 'https://arama.example.com', 'newsletter_provider' => 'adres', 'newsletter_action' => 'https://bulten.example.com/kayit', 'donation_url' => 'https://bagis.example.com']);
        $this->draftSettings('icerik', ['categories' => array_map(fn (string $slug, string $name) => ['slug' => $slug, 'name' => ['tr' => $name]], ['kent', 'deniz', 'kultur', 'ekonomi', 'spor', 'gorus'], ['Kent', 'Deniz', 'Kültür', 'Ekonomi', 'Spor', 'Görüş'])]);
        $this->draftSettings('gizlilik', ['enabled' => false]);
        app(Publisher::class)->publish(['gorunum', 'entegrasyonlar', 'icerik', 'gizlilik']);

        $sample = require resource_path('library/ornek.php');
        $sample['settings'] = array_map(fn (string $text) => ['tr' => $text], $look->texts) + $sample['settings'];
        $sample['settings']['name'] = $look->isFictional() ? $look->name : app(Settings::class)->live('genel')['name'];
        $sample['pages']['home']['blocks'] = [
            $sample['heroes'][app(SiteDesign::class)->default(Family::Hero)],
            ['type' => 'latestnews', 'content' => ['title' => ['tr' => 'Son haberler'], 'count' => 6]],
            $sample['blocks']['textimage'],
            $sample['blocks']['calltoaction'],
        ];
        app(DemoContent::class)->load($sample, resource_path('library/gorseller'));

        $real = $this->get('/')->assertOk()->getContent();

        $this->assertSame($this->outline($preview), $this->outline($real));
        $this->assertStringContainsString($css, $preview);
        $this->assertStringContainsString($css, $real);
        $this->assertSame([], array_diff(array_keys(app(DesignRegistry::class)->all()), array_keys(config('designs.items'))));
    }

    public static function homePages(): array
    {
        return [
            'ajans' => ['kurgu-dalgakiran', []],
            'yayın' => ['kurgu-korfez-gunlugu', []],
            'elle seçilmiş' => ['kurgu-korfez-gunlugu', ['header' => 'header-mega', 'hero' => 'hero-event', 'card' => 'card-author', 'footer' => 'footer-hours']],
            'görsel üstü menü' => ['ferah', ['header' => 'header-transparent', 'hero' => 'hero-fullbleed', 'card' => 'card-cover', 'footer' => 'footer-donation']],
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
