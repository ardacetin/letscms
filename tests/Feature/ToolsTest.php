<?php

namespace Tests\Feature;

use App\Settings\Publisher;
use App\Settings\Settings;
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
        $this->withVite();
        preg_match_all('#build/assets/(announcement|dock|accessibility|consent|dialog)-#', $this->get($path)->assertOk()->getContent(), $files);

        return array_values(array_unique($files[1]));
    }

    public function test_closed_tools_load_nothing_and_keep_their_settings(): void
    {
        $this->assertSame([], $this->files());

        $this->publishSettings('yukari-don', ['enabled' => true, 'threshold' => 640]);
        $this->assertSame(['dock', 'dialog'], $this->files());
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

    public function test_unusable_settings_cannot_be_published(): void
    {
        foreach ([
            'duyuru' => ['enabled' => true, 'text' => []],
            'hizli-iletisim' => ['enabled' => true, 'phone_enabled' => false, 'email_enabled' => false, 'whatsapp_enabled' => false],
            'erisilebilirlik' => ['enabled' => true, 'controls' => []],
            'yukari-don' => ['enabled' => true, 'icon' => 'yok', 'label' => []],
        ] as $section => $values) {
            $this->draftSettings($section, $values);

            try {
                app(Publisher::class)->publish([$section]);
                $this->fail("$section yayımlandı.");
            } catch (ValidationException) {
                $this->assertSame(1, app(Settings::class)->version($section));
            }
        }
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
