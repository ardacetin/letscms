<?php

namespace Tests\Feature;

use App\Settings\ConsentPolicy;
use App\Settings\Publisher;
use App\Settings\Settings;
use App\Tools\Consent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Çerez bildirimi, tercih kaydı ve izin isteyen servisler. Tarayıcı davranışı ayrıca denenir. */
class ConsentTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const GA4 = ['ga4_enabled' => true, 'ga4_id' => 'G-ABCDEF1234'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
    }

    private function decide(array $categories, array $fields = [], array $headers = [])
    {
        return $this->postJson('/tercih', $fields + ['surum' => app(ConsentPolicy::class)->version(), 'kategoriler' => $categories, 'dil' => 'tr'], $headers + ['Origin' => 'http://localhost']);
    }

    private function preference($response): ?array
    {
        return json_decode((string) $response->getCookie('tercih_letsdigital', false)?->getValue(), true);
    }

    public function test_only_information_is_offered_when_nothing_asks_for_consent(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-consent ', false)->assertSee('data-preferences', false)->assertSee('Çerez tercihleri');
    }

    public function test_page_is_identical_for_every_visitor_and_contacts_no_third_party(): void
    {
        $this->connectServices(self::GA4 + ['gtm_enabled' => true, 'gtm_id' => 'GTM-ABCDEF', 'meta_enabled' => true, 'meta_id' => '1234567890123', 'maps_enabled' => true, 'maps_id' => 'https://www.google.com/maps/embed?pb=!1m1', 'youtube_enabled' => true]);
        $this->page('İletişim', 'iletisim', ['template' => 'contact']);

        foreach (['/', '/iletisim'] as $path) {
            $clean = $this->get($path)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('#<(?:script|iframe|img|link)[^>]+(?:src|href)="https://(?!localhost)[^"]*(?:google|facebook|youtube)#', $clean);
            $this->assertStringNotContainsString('<iframe', $clean);

            $decided = $this->withUnencryptedCookie('tercih_letsdigital', json_encode(['v' => 'x', 'k' => ['analitik'], 't' => 1, 's' => 9999999999, 'n' => 'y']))->get($path)->getContent();
            $strip = fn (string $html) => preg_replace('/name="_token" value="[^"]+"/', '', $html);
            $this->assertSame($strip($clean), $strip($decided), 'Tercih sayfaya işlenmemeli; önbellekten başkasına geçebilir.');
        }
    }

    public function test_first_layer_offers_equal_choices(): void
    {
        $this->connectServices(self::GA4);
        $html = $this->get('/')->getContent();
        preg_match('#<div class="consent-actions">(.*?)</div>#s', $html, $actions);
        preg_match_all('#<button type="button" ([^>]*)>#', $actions[1], $buttons);

        $this->assertCount(3, $buttons[1]);
        // Düğmelerden hiçbiri ayrı bir sınıf veya stil taşımaz.
        $this->assertSame([], preg_grep('/class|style/', $buttons[1]));
        $this->assertStringNotContainsString('checked', $html);
        $this->assertStringContainsString('/cerez-politikasi', $html);
    }

    public function test_choices_are_recorded_with_minimum_data(): void
    {
        $this->connectServices(self::GA4 + ['meta_enabled' => true, 'meta_id' => '1234567890123']);

        $all = $this->decide(['analitik', 'pazarlama'])->assertOk();
        $some = $this->decide(['analitik'], ['no' => $this->preference($all)['n']])->assertOk();
        $none = $this->decide([], ['no' => $this->preference($all)['n']])->assertOk();

        $this->assertSame(['kabul', 'secim', 'ret'], DB::table('consent_records')->orderBy('id')->pluck('action')->all());
        $this->assertSame(1, DB::table('consent_records')->distinct()->count('uuid'));
        $this->assertSame([['analitik'], []], [$this->preference($some)['k'], $this->preference($none)['k']]);
        $this->assertEqualsCanonicalizing(['id', 'uuid', 'action', 'categories', 'policy', 'locale', 'decided_at', 'expires_at'], DB::getSchemaBuilder()->getColumnListing('consent_records'));
        $this->assertStringNotContainsString('127.0.0.1', json_encode(DB::table('consent_records')->get()));

        $cookie = $all->getCookie('tercih_letsdigital', false);
        $this->assertSame(['lax', false], [$cookie->getSameSite(), $cookie->isHttpOnly()]);
        $this->assertEqualsWithDelta(180 * 86400, $cookie->getMaxAge(), 90);
    }

    public function test_forged_stale_or_foreign_choices_are_refused(): void
    {
        $this->connectServices(self::GA4);

        $this->decide(['pazarlama'])->assertStatus(409);
        $this->decide(['analitik'], ['surum' => 'eski'])->assertStatus(409);
        $this->decide(['analitik'], headers: ['Origin' => 'https://baska.example'])->assertForbidden();
        $this->post('/tercih', ['surum' => 'x', 'kategoriler' => []], ['Origin' => 'http://localhost'])->assertForbidden();
        $this->assertDatabaseCount('consent_records', 0);
    }

    /** Yeni amaç, kategori değişikliği ve geri alma eski izni canlandırmaz. */
    public function test_expanding_purposes_invalidates_old_consent_and_rollback_never_revives_it(): void
    {
        $this->connectServices(self::GA4);
        $versions = [app(ConsentPolicy::class)->version()];
        $this->draftSettings('gorunum', ['header' => 'header-mega']);
        app(Publisher::class)->publish(['gorunum']);
        $this->assertSame($versions[0], app(ConsentPolicy::class)->version(), 'Tema değişikliği izni etkilememeli.');

        $row = fn (string $service, string $category) => ['service' => $service, 'name' => $service, 'provider' => 'X', 'category' => $category, 'cookie' => 'c', 'tracking' => true];
        $inventory = app(Settings::class)->live('gizlilik')['inventory'];
        $this->publishTogether(['gizlilik' => ['inventory' => [...$inventory, $row('meta', 'pazarlama')]], 'entegrasyonlar' => ['meta_enabled' => true, 'meta_id' => '1234567890123']]);
        $versions[] = app(ConsentPolicy::class)->version();
        $this->publishSettings('entegrasyonlar', ['meta_enabled' => false]);
        $this->publishSettings('entegrasyonlar', ['meta_enabled' => true]);
        $versions[] = app(ConsentPolicy::class)->version();
        $this->publishSettings('gizlilik', ['policy_version' => '2']);
        $versions[] = app(ConsentPolicy::class)->version();
        app(Publisher::class)->restoreVersion('gizlilik', app(Settings::class)->version('gizlilik') - 1);
        app(Publisher::class)->publish(['gizlilik']);
        $versions[] = app(ConsentPolicy::class)->version();

        $this->assertCount(5, array_unique($versions), implode(' ', $versions));
        $this->assertDatabaseCount('consent_records', 0);
    }

    public function test_contradictory_settings_cannot_be_published(): void
    {
        $refused = function (array $sections, string $expected) {
            foreach ($sections as $section => $values) {
                $this->draftSettings($section, $values);
            }

            $messages = implode(' ', array_column(app(Publisher::class)->problems(array_keys($sections)), 'message'));
            $this->assertStringContainsString($expected, $messages);

            try {
                app(Publisher::class)->publish(array_keys($sections));
                $this->fail('Çelişkili ayar yayımlandı.');
            } catch (ValidationException) {
                foreach (array_keys($sections) as $section) {
                    app(Publisher::class)->discardDraft($section);
                }
            }
        };

        $refused(['gizlilik' => ['inventory' => [['service' => '', 'name' => 'Ölçüm', 'provider' => 'X', 'category' => 'zorunlu', 'cookie' => '_x', 'tracking' => true]]]], 'zorunlu kategoride olamaz');

        $this->connectServices(self::GA4);
        $refused(['gizlilik' => ['categories' => array_values(array_filter(app(Settings::class)->live('gizlilik')['categories'], fn (array $row) => $row['slug'] !== 'analitik'))]], 'artık var olmayan bir kategoriye');
    }

    /** Eksiği olan servis yayını durdurmaz ama ziyaretçiye hiçbir istek, çerez veya kimlik göndermez. */
    public function test_a_service_is_not_loaded_until_everything_it_needs_is_ready(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $page = $this->page('Çerez politikası', 'cerez-politikasi');
        $loads = fn () => str_contains($this->get('/')->assertOk()->getContent(), 'G-ABCDEF1234');

        $this->save('entegrasyonlar', ['ga4_enabled' => true], type: 'yayinla')->assertOk()->assertJsonPath('variant', 'warning');
        $this->assertStringContainsString('kimlik veya adres', $this->save('entegrasyonlar', ['donation_url' => 'https://bagis.example.org'])->assertOk()->getContent().$this->get('/admin/ayarlar/entegrasyonlar')->getContent());
        $this->save('entegrasyonlar', self::GA4, type: 'yayinla')->assertOk();
        $this->assertFalse($loads());

        foreach ([['policy_page' => (string) $page->id], ['enabled' => true]] as $step) {
            $this->save('gizlilik', $step, type: 'yayinla')->assertOk();
            $this->assertFalse($loads());
            $this->get('/admin')->assertSee('Google Analytics 4 (eksik bilgi var)');
        }

        $this->save('gizlilik', ['reviewed' => true], type: 'yayinla')->assertOk();
        $this->assertTrue($loads());
        $this->get('/cerez-politikasi')->assertSee('_ga_*');

        foreach ([['enabled' => false], ['enabled' => true, 'reviewed' => false], ['reviewed' => true, 'policy_page' => '']] as $step) {
            $this->save('gizlilik', $step, type: 'yayinla')->assertOk()->assertJsonPath('variant', 'warning');
            $this->assertFalse($loads(), json_encode($step));
        }
    }

    public function test_blank_consent_texts_fall_back_and_a_row_follows_its_service(): void
    {
        $this->connectServices(self::GA4);
        $this->publishSettings('gizlilik', [
            'reject' => ['tr' => ''], 'policy_version' => null, 'consent_days' => null,
            'inventory' => [['service' => 'ga4', 'name' => '', 'provider' => '', 'category' => 'pazarlama', 'cookie' => '_ga', 'tracking' => true]],
        ]);

        $this->get('/')->assertSee(trans('site.consent.reject', [], 'tr'));
        $this->assertSame(['1', 180], [app(Settings::class)->live('gizlilik')['policy_version'], app(Settings::class)->live('gizlilik')['consent_days']]);
        $category = collect(app(Consent::class)->view(false)['categories'])->firstWhere('slug', 'analitik');
        $this->assertSame(['_ga'], array_column($category['inventory'], 'cookie'));
    }

    public function test_preview_never_carries_service_ids(): void
    {
        $this->connectServices(self::GA4);
        $this->actingAs($this->admin(), 'twill_users');

        $this->get('/admin/onizleme')->assertOk()->assertSee('data-consent ', false)->assertDontSee('G-ABCDEF1234')->assertSee('"preview":true', false);
    }

    public function test_panel_shows_records_but_cannot_add_or_change_them(): void
    {
        $this->connectServices(self::GA4);
        $this->decide(['analitik']);
        DB::table('consent_records')->insert(['uuid' => 'eski', 'action' => 'ret', 'categories' => '[]', 'policy' => '1.1', 'locale' => 'tr', 'decided_at' => now()->subDays(800), 'expires_at' => now()->subDays(620)]);
        $this->actingAs($this->admin(), 'twill_users');

        $this->get('/admin/tercih-kayitlari')->assertOk()->assertSee('Tümüne izin')->assertSee('eski');
        $this->post('/admin/tercih-kayitlari')->assertMethodNotAllowed();
        $this->delete('/admin/tercih-kayitlari/suresi-dolan')->assertRedirect();
        $this->assertDatabaseCount('consent_records', 1);
    }
}
