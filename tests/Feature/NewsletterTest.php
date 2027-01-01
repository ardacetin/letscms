<?php

namespace Tests\Feature;

use App\Settings\SectionRegistry;
use App\Settings\Sections\Integrations;
use App\Settings\Settings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden bağlanan bülten servisi. Servislerin yerine sahte yanıt konur; gerçek istek çıkmaz. */
class NewsletterTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;
    use ManagesSettings;

    private const MAILCHIMP = ['newsletter_provider' => 'mailchimp', 'mailchimp_list' => 'a1b2c3d4e5'];

    private const MAILERLITE = ['newsletter_provider' => 'mailerlite', 'mailerlite_key' => 'cok-gizli-anahtar-5128', 'mailerlite_list' => '4243829086487936'];

    private const MEMBER = 'https://us21.api.mailchimp.com/3.0/lists/a1b2c3d4e5/members/';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home', 'blocks' => [$this->block(1, 'newsletter', ['title' => ['tr' => 'Ayda bir mektup']])]]);
        $this->useDesign(['footer' => 'footer-newsletter']);
        $this->actingAs($this->admin(), 'twill_users');
    }

    /** Uydurma anahtar parçalardan kurulur; tek parça yazılırsa GitHub gerçek anahtar sanıp gönderimi durdurur. */
    private static function key(string $server = 'us21'): string
    {
        return str_repeat('0a1b2c3d', 4).'-'.$server;
    }

    private function connect(array $content): void
    {
        $this->save('entegrasyonlar', $content)->assertOk();
        $this->publish('entegrasyonlar')->assertSessionHasNoErrors();
    }

    private function signUp(string $email = 'Deniz@example.test', array $more = [])
    {
        $this->app->detectEnvironment(fn () => 'production');

        return $this->withSession(['_token' => 'canli'])->withHeader('X-CSRF-TOKEN', 'canli')->from('/')->post('/bulten', $more + ['email' => $email, 'locale' => 'tr', 'yer' => 'bulten-alt']);
    }

    public function test_the_service_is_chosen_previewed_published_and_reverted_in_the_panel(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Bültene kaydol')->assertDontSee('Ayda bir mektup');
        $this->post('/bulten', ['email' => 'deniz@example.test'])->assertNotFound();

        $this->save('entegrasyonlar', self::MAILCHIMP + ['mailchimp_key' => self::key()])->assertOk();
        $this->get('/')->assertDontSee('Bültene kaydol');
        $this->get('/admin/onizleme')->assertOk()->assertSee('Bültene kaydol')->assertSee('disabled', false);

        $this->publish('entegrasyonlar')->assertSessionHasNoErrors();
        $this->get('/')->assertSee('id="bulten-alt"', false)->assertSee('id="bulten-blok-1"', false)->assertSee('Ayda bir mektup')->assertSee('Her iletideki bağlantıyla ayrılabilirsiniz.');

        $this->post('/admin/ayarlar/entegrasyonlar/surum/1');
        $this->publish('entegrasyonlar');
        $this->get('/')->assertDontSee('Bültene kaydol');
    }

    public function test_mailchimp_receives_the_address_and_asks_for_confirmation(): void
    {
        $this->connect(self::MAILCHIMP + ['mailchimp_key' => self::key()]);
        Http::fake([self::MEMBER.'*' => Http::response(['status' => 'pending'])]);

        $this->signUp()->assertRedirectContains('#bulten-alt')->assertSessionHas('newsletter_status', ['bulten-alt' => 'sent']);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
            && str_starts_with($request->url(), self::MEMBER.md5('deniz@example.test'))
            && $request->data() === ['email_address' => 'Deniz@example.test', 'status_if_new' => 'pending', 'language' => 'tr']
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('site:'.self::key())));
        $this->get('/')->assertSee('Kaydınız alındı.');
    }

    public function test_someone_who_left_the_list_comes_back_only_after_confirming(): void
    {
        $this->connect(self::MAILCHIMP + ['mailchimp_key' => self::key(), 'newsletter_confirm' => false]);
        Http::fake([self::MEMBER.'*' => Http::response(['status' => 'unsubscribed'])]);
        $this->signUp()->assertSessionHas('newsletter_status', ['bulten-alt' => 'sent']);

        Http::assertSent(fn (Request $request) => $request->method() === 'PUT' && $request['status_if_new'] === 'subscribed');
        Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && $request->data() === ['status' => 'pending']);
    }

    public function test_mailerlite_receives_the_address_with_its_group(): void
    {
        $this->connect(self::MAILERLITE);
        Http::fake(['connect.mailerlite.com/api/subscribers' => Http::response(['data' => []], 201)]);

        $this->signUp()->assertSessionHas('newsletter_status', ['bulten-alt' => 'sent']);
        Http::assertSent(fn (Request $request) => $request->data() === ['email' => 'Deniz@example.test', 'groups' => ['4243829086487936']]
            && $request->hasHeader('Authorization', 'Bearer '.self::MAILERLITE['mailerlite_key']));
    }

    public function test_a_refusal_is_shown_and_the_address_is_not_logged(): void
    {
        $this->connect(self::MAILERLITE);
        Http::fake(['connect.mailerlite.com/*' => Http::response(['message' => 'deniz@example.test'], 422)]);
        Log::spy();

        $this->signUp()->assertSessionHas('newsletter_status', ['bulten-alt' => 'failed']);
        Log::shouldHaveReceived('error')->once()->withArgs(fn (string $text, array $context) => $context === ['service' => 'MailerLite', 'status' => 422]);
        $this->get('/')->assertSee('Kaydınız yapılamadı.');
    }

    public function test_bad_addresses_and_bots_never_reach_the_service(): void
    {
        $this->connect(self::MAILERLITE);
        Http::fake();

        $this->signUp('gecersiz')->assertSessionHas('newsletter_status', ['bulten-alt' => 'invalid']);
        $this->get('/')->assertSee('aria-invalid="true"', false)->assertSee('value="gecersiz"', false)->assertSee('Geçerli bir e-posta adresi yazın.');
        $this->signUp(more: ['web_sitesi' => 'https://spam.example'])->assertSessionHas('newsletter_status', ['bulten-alt' => 'failed']);
        $this->signUp(more: ['email' => ['a' => 'b'], 'yer' => '"><script>'])->assertSessionHas('newsletter_status', ['bulten-alt' => 'invalid']);
        Http::assertNothingSent();
    }

    public function test_nothing_is_sent_when_the_site_is_not_live(): void
    {
        $this->connect(self::MAILCHIMP + ['mailchimp_key' => self::key()]);
        Http::fake();
        $this->post('/bulten', ['email' => 'deniz@example.test', 'locale' => 'tr'])->assertSessionHas('newsletter_status', ['bulten-alt' => 'sent']);
        Http::assertNothingSent();
    }

    public function test_the_connection_test_lists_audiences_and_groups(): void
    {
        Http::fake([
            'us21.api.mailchimp.com/3.0/lists?*' => Http::response(['lists' => [['id' => 'a1b2c3d4e5', 'name' => 'Aylık bülten']]]),
            'connect.mailerlite.com/api/groups?*' => Http::response([], 401),
        ]);
        $this->post('/admin/baglanti-sina/mailchimp')->assertSessionHasErrors(['sina' => 'Mailchimp için API anahtarını yazıp taslağı kaydedin.']);
        $this->save('entegrasyonlar', ['mailchimp_key' => self::key(), 'mailerlite_key' => 'yanlis'])->assertOk();

        $this->post('/admin/baglanti-sina/mailchimp')->assertSessionHas('durum', 'Mailchimp bağlantısı çalışıyor. Listeler ve kimlikleri: Aylık bülten (a1b2c3d4e5)');
        $this->post('/admin/baglanti-sina/mailerlite')->assertSessionHasErrors(['sina' => 'MailerLite anahtarı kabul etmedi (yanıt kodu 401). Anahtarı denetleyin.']);
    }

    public function test_an_incomplete_service_does_not_block_other_changes_and_a_key_cannot_point_elsewhere(): void
    {
        foreach (['mailchimp', 'mailerlite', 'adres'] as $provider) {
            $address = "https://bagis.example.org/$provider";
            $this->save('entegrasyonlar', ['newsletter_provider' => $provider, 'donation_url' => $address], type: 'yayinla')->assertOk()->assertJsonPath('variant', 'warning');
            $this->assertSame($address, app(Settings::class)->live('entegrasyonlar')['donation_url']);
            $this->assertArrayNotHasKey('newsletter', Integrations::siteServices(app(Settings::class)->live('entegrasyonlar')));
            $this->post('/bulten', ['email' => 'deniz@example.test', 'locale' => 'tr'])->assertNotFound();
        }

        $this->save('entegrasyonlar', ['mailchimp_key' => self::key('evil.example/')])->assertUnprocessable();
    }

    public function test_an_address_saved_before_the_services_existed_keeps_working(): void
    {
        $section = app(SectionRegistry::class)->find('entegrasyonlar');
        $this->assertSame('adres', $section->complete(['newsletter_action' => 'https://bulten.example.com'])['newsletter_provider']);
        $this->assertSame('kapali', $section->complete(['newsletter_action' => null])['newsletter_provider']);
    }

    public function test_keys_are_encrypted_and_only_the_integrations_area_can_change_them(): void
    {
        $this->connect(self::MAILERLITE);

        foreach (['setting_sections', 'setting_versions', 'setting_logs', 'setting_secrets'] as $table) {
            $this->assertStringNotContainsString(self::MAILERLITE['mailerlite_key'], json_encode($this->app['db']->table($table)->get()), $table);
        }

        foreach (['/admin/ayarlar/entegrasyonlar', '/admin/ayarlar/entegrasyonlar/yayin', '/admin/gecmis', '/'] as $url) {
            $this->get($url)->assertDontSee(self::MAILERLITE['mailerlite_key']);
        }

        $this->actingAs($this->editor(), 'twill_users');
        $this->save('entegrasyonlar', ['newsletter_provider' => 'kapali'])->assertForbidden();
        $this->post('/admin/baglanti-sina/mailerlite')->assertForbidden();
    }
}
