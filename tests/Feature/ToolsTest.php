<?php

namespace Tests\Feature;

use App\Settings\Publisher;
use App\Settings\Settings;
use App\Tools\SiteTools;
use Illuminate\Validation\ValidationException;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden açılıp kapatılan site araçları. */
class ToolsTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $this->publishSettings('gizlilik', ['enabled' => false]);
    }

    /** @return list<string> sayfanın araçlar için istediği dosyalar */
    private function files(string $path = '/'): array
    {
        $this->showAssets();
        preg_match_all('#/tools/(announcement|dock|accessibility|consent)\.(?:css|js)#', $this->get($path)->assertOk()->getContent(), $files);

        return array_values(array_unique($files[1]));
    }

    public function test_closed_tools_load_nothing_and_keep_their_settings(): void
    {
        $this->assertSame([], $this->files());

        $this->publishSettings('yukari-don', ['enabled' => true, 'threshold' => 640]);
        $this->assertSame(['dock'], $this->files());
        $this->get('/')->assertSee('640');

        $this->publishSettings('yukari-don', ['enabled' => false]);
        $this->assertSame([], $this->files());
        $this->assertSame(640, app(Settings::class)->live('yukari-don')['threshold']);
    }

    public function test_every_tool_opens_from_its_own_settings(): void
    {
        $this->publishSettings('duyuru', ['enabled' => true, 'text' => ['tr' => 'Kütüphane cumartesi kapalı'], 'title' => ['tr' => 'Duyuru'], 'dismissible' => true]);
        $this->publishSettings('hizli-iletisim', ['enabled' => true, 'phone_enabled' => true, 'phone' => '+90 212 555 11 22', 'whatsapp_enabled' => true, 'whatsapp' => '+90 532 555 11 22', 'email_enabled' => false]);
        $this->publishSettings('erisilebilirlik', ['enabled' => true, 'controls' => ['metin', 'kontrast'], 'label' => ['tr' => 'Görünüm'], 'accessible_name' => ['tr' => 'Görünüm ve okuma ayarları'], 'position' => 'sol-alt']);

        $html = $this->get('/')->assertSee('Kütüphane cumartesi kapalı')->assertSee('tel:+902125551122')->assertSee('https://wa.me/905325551122')
            ->assertSee('Görünüm ve okuma ayarları')->assertDontSee('mailto:')->getContent();
        $this->assertStringContainsString('data-switch="kontrast"', $html);
        $this->assertStringNotContainsString('data-switch="hareket"', $html);
        // WhatsApp yalnızca bağlantıdır; sayfa ondan hiçbir şey yüklemez.
        $this->assertDoesNotMatchRegularExpression('#(?:src|rel="pre[a-z]+" href)="[^"]*wa\.me#', $html);
    }

    public function test_scope_dates_and_language_decide_where_a_tool_appears(): void
    {
        $text = 'Kıyı yolu trafiğe kapalı';
        $contact = $this->page('İletişim', 'iletisim', ['template' => 'contact']);
        $this->page('Hakkımızda', 'hakkimizda', ['title' => ['tr' => 'Hakkımızda', 'en' => 'About'], 'slug' => ['tr' => 'hakkimizda', 'en' => 'about']], ['tr', 'en']);
        $base = ['enabled' => true, 'text' => ['tr' => $text, 'en' => 'Coast road closed']];

        $this->publishSettings('duyuru', $base + ['scope' => 'dahil', 'scope_pages' => [(string) $contact->id]]);
        $this->get('/iletisim')->assertSee($text);
        $this->get('/')->assertDontSee($text);

        $this->publishSettings('duyuru', ['scope' => 'haric', 'scope_types' => ['home'], 'scope_pages' => []]);
        $this->get('/')->assertDontSee($text);
        $this->get('/iletisim')->assertSee($text);

        $this->publishSettings('duyuru', ['scope' => 'hepsi', 'locales' => ['en']]);
        $this->get('/iletisim')->assertDontSee($text);
        $this->get('/en/about')->assertSee('Coast road closed');

        $this->publishSettings('duyuru', ['locales' => [], 'starts_at' => now()->addDay()->utc()->toIso8601String(), 'ends_at' => now()->addDays(3)->utc()->toIso8601String()]);
        $this->get('/')->assertDontSee($text);
        $this->travel(2)->days();
        $this->get('/')->assertSee($text);
        $this->travel(2)->days();
        $this->get('/')->assertDontSee($text);
    }

    /** Eksik bırakılan araç yayını durdurmaz; tamamlanana kadar sitede görünmez ve panel eksiği söyler. */
    public function test_an_incomplete_tool_is_published_but_stays_hidden(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        foreach ([
            'duyuru' => ['enabled' => true, 'text' => []],
            'hizli-iletisim' => ['enabled' => true, 'phone_enabled' => false, 'email_enabled' => false, 'whatsapp_enabled' => false],
            'erisilebilirlik' => ['enabled' => true, 'controls' => []],
            'yukari-don' => ['enabled' => true, 'scope' => 'dahil'],
        ] as $section => $values) {
            $this->save($section, $values, type: 'yayinla')->assertOk()->assertJsonPath('variant', 'warning');
            $this->assertSame(2, app(Settings::class)->version($section), $section);
            $this->get("/admin/ayarlar/$section")->assertOk()->assertSee('pnl-aside__notice', false);
        }

        $this->assertSame([], $this->files('/'));
    }

    public function test_a_button_always_has_a_face_and_a_name_that_contains_its_text(): void
    {
        $this->publishSettings('yukari-don', ['enabled' => true, 'icon' => 'yok', 'label' => []]);
        $button = app(SiteTools::class)->for(null)->button('yukari-don');
        $this->assertSame([__('site.tools.top'), __('site.tools.top')], [$button['label'], $button['name']]);

        $this->publishSettings('yukari-don', ['label' => ['tr' => 'Başa dön'], 'accessible_name' => ['tr' => 'Yukarı']]);
        $this->assertSame('Başa dön', app(SiteTools::class)->for(null)->button('yukari-don')['name']);
    }

    public function test_an_end_before_the_start_is_refused(): void
    {
        $this->draftSettings('duyuru', ['starts_at' => now()->addDays(2)->toIso8601String(), 'ends_at' => now()->addDay()->toIso8601String()]);
        $this->expectException(ValidationException::class);
        app(Publisher::class)->publish(['duyuru']);
    }

    public function test_consent_notice_ignores_tool_rules(): void
    {
        $this->publishSettings('yukari-don', ['enabled' => true, 'scope' => 'dahil', 'scope_types' => ['contact']]);
        $this->connectServices(['ga4_enabled' => true, 'ga4_id' => 'G-ABCDEF1234']);

        foreach (['/', '/cerez-politikasi'] as $path) {
            $this->assertContains('consent', $this->files($path));
            $this->get($path)->assertSee('data-consent', false)->assertSee('data-open-dialog="cerez-tercihleri"', false);
        }
    }
}
