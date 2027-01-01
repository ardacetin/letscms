<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Page;
use App\Models\SettingLog;
use App\Models\SettingVersion;
use App\Models\WebhookDelivery;
use App\Repositories\PageRepository;
use App\Settings\Package;
use App\Settings\Secrets;
use App\Webhook\Event;
use App\Webhook\Sender;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Olay bildirimleri. Gerçek adrese istek gitmez; istekler yakalanır, DNS yanıtı sahtedir. */
class WebhookTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const KEY = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSwabcdefgh';

    /** @var list<string> alan adının çözüldüğü adresler */
    private array $addresses = ['93.184.216.34'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->app->bind(Sender::class, fn () => new class(fn () => $this->addresses) extends Sender
        {
            public function __construct(private readonly \Closure $lookup) {}

            protected function addresses(string $host): array
            {
                return ($this->lookup)();
            }
        });
    }

    private function open(array $events, bool $live = true): void
    {
        $this->publishSettings('webhook', [
            'enabled_1' => true, 'name_1' => 'Bülten', 'url_1' => 'https://alici.example.test/kanca?gizli=1', 'events_1' => array_column($events, 'value'),
            'secret_1' => Secrets::store('webhook', 'secret_1', self::KEY),
        ]);
        // Canlı ortam denetimi yalnızca gönderimi ilgilendirir; CSRF korumasını Laravel testte kendisi atlar.
        $live && $this->withoutMiddleware(PreventRequestForgery::class)->app->detectEnvironment(fn () => 'production');
        $this->withServerVariables(['HTTPS' => 'on']);
    }

    /** @return list<array{string, array}> giden bildirimlerin türü ve verisi */
    private function sent(): array
    {
        return Http::recorded()->map(fn (array $pair) => [$pair[0]->data()['type'], $pair[0]->data()['data']])->all();
    }

    /** Twill denetleyicileri isteği kurucuda alır; testte rota nesnesi ikinci istekte de aynıdır. */
    private function freshControllers(): static
    {
        collect(app('router')->getRoutes()->getRoutes())->each->flushController();

        return $this;
    }

    private function inPanel(): static
    {
        return $this->actingAs($this->admin(), 'twill_users');
    }

    public function test_nothing_is_recorded_until_an_address_is_published(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda');
        $this->draftSettings('webhook', ['enabled_1' => true, 'url_1' => 'https://alici.example.test', 'events_1' => [Event::Updated->value]]);
        $this->inPanel()->put('/admin/pages/publish', ['id' => $page->id, 'active' => true])->assertOk();
        $this->assertDatabaseCount('webhook_deliveries', 0);
    }

    public function test_publishing_in_the_panel_sends_one_signed_message(): void
    {
        Http::fake(['alici.example.test/*' => Http::response('', 204)]);
        $page = $this->page('Hakkımızda', 'hakkimizda', ['published' => false]);
        $this->open([Event::Published, Event::Unpublished, Event::Deleted, Event::Updated]);

        $this->inPanel()->putJson('/admin/pages/publish', ['id' => $page->id, 'active' => false])->assertOk();
        $this->assertSame('content.published', $this->sent()[0][0]);
        $this->assertSame(['tr' => 'Hakkımızda'], $this->sent()[0][1]['title']);

        /** @var Request $request */
        $request = Http::recorded()[0][0];
        [$id, $time] = [$request->header('webhook-id')[0], (int) $request->header('webhook-timestamp')[0]];
        $this->assertSame('v1,'.base64_encode(hash_hmac('sha256', "$id.$time.{$request->body()}", base64_decode(substr(self::KEY, 6)), true)), $request->header('webhook-signature')[0]);
        $this->assertSame('gitti', WebhookDelivery::query()->sole()->status);

        $this->freshControllers()->putJson('/admin/pages/publish', ['id' => $page->id, 'active' => true])->assertOk();
        $this->freshControllers()->postJson('/admin/pages/bulkPublish', ['ids' => (string) $page->id, 'publish' => true])->assertOk();
        $this->deleteJson("/admin/pages/$page->id")->assertOk();
        $this->assertSame(['content.published', 'content.unpublished', 'content.published', 'content.deleted'], array_column($this->sent(), 0));
    }

    public function test_drafts_and_previews_send_nothing(): void
    {
        Http::fake();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $draft = $this->page('Taslak', 'taslak', ['published' => false]);
        $this->open(array_filter(Event::cases(), fn (Event $event) => $event !== Event::Test));
        $this->inPanel()->get('/admin')->assertOk();
        $before = WebhookDelivery::query()->count();

        $this->get('/admin/onizleme')->assertOk();
        $this->get('/admin')->assertOk();
        app(PageRepository::class)->update($draft->id, ['title' => ['tr' => 'Taslak 2'], 'languages' => [['value' => 'tr', 'published' => true]], 'published' => false]);
        $this->get('/admin')->assertOk();
        $this->draftSettings('genel', ['phone' => '0212 000 00 00']);
        $this->get('/admin')->assertOk();
        $this->assertSame($before, WebhookDelivery::query()->count());
        $this->assertSame('Taslak 2', Page::query()->find($draft->id)->title);
    }

    public function test_form_message_carries_no_visitor_data(): void
    {
        Http::fake(['alici.example.test/*' => Http::response('ok')]);
        $form = $this->form();
        $this->open([Event::FormSubmitted]);

        $this->from('/')->post("/form/$form->id", ['alan_1' => 'Derya Deniz', 'alan_2' => 'derya@example.test', 'alan_3' => 'Merhaba, nasılsınız?'])->assertSessionHas('form_status');
        $this->assertEquals([['form.submitted', ['form_id' => $form->id, 'form' => $form->title, 'locale' => 'tr']]], $this->sent());
        $this->assertStringNotContainsString('Derya', WebhookDelivery::query()->sole()->toJson());
    }

    public function test_failed_delivery_is_retried_later_and_finally_given_up(): void
    {
        Http::fake(['alici.example.test/*' => fn () => $this->attempts++ === 1 ? throw new ConnectionException('gizli ayrıntı') : Http::response('hata', 500)]);
        $page = $this->page('Hakkımızda', 'hakkimizda');
        $this->open([Event::Unpublished]);
        $this->inPanel()->putJson('/admin/pages/publish', ['id' => $page->id, 'active' => true])->assertOk();
        $delivery = WebhookDelivery::query()->sole();
        $this->assertSame(['bekliyor', 500, 1], [$delivery->status, $delivery->response_status, $delivery->attempts]);

        $this->get('/admin')->assertOk();
        Http::assertSentCount(1);

        foreach ([1, 5, 30, 120, 720] as $minutes) {
            $this->travel($minutes * 60 + 1)->seconds();
            // Denemeyi siteye gelen herhangi bir istek başlatır.
            $this->get('/robots.txt')->assertOk();
        }

        $delivery->refresh();
        $this->assertSame(['olmadi', 6], [$delivery->status, $delivery->attempts]);
        $this->assertCount(1, Http::recorded()->map(fn (array $pair) => $pair[0]->header('webhook-id')[0])->unique());
        $this->get('/admin/bildirimler')->assertOk()->assertSee('Teslim edilemedi')->assertSee('alici.example.test')->assertDontSee('gizli=1')->assertDontSee('gizli ayrıntı');

        $this->travel(31)->days();
        $this->post("/admin/bildirimler/$delivery->id/yeniden")->assertSessionHasErrors();
    }

    private int $attempts = 0;

    public function test_internal_addresses_and_redirects_are_refused(): void
    {
        foreach (['127.0.0.1', '10.0.0.5', '169.254.169.254', '192.168.1.1', '100.64.0.1', '::1', 'fd00::1', '::ffff:127.0.0.1', '64:ff9b::7f00:1', '224.0.0.1', '0.0.0.0'] as $ip) {
            $this->assertFalse(Sender::isPublic($ip), $ip);
        }

        $this->assertTrue(Sender::isPublic('93.184.216.34'));
        Http::fake(['alici.example.test/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/'])]);
        $this->open([Event::Published]);
        $this->inPanel();

        // Birden çok kayıttan biri bile iç ağa çıkıyorsa gönderilmez.
        $this->addresses = ['93.184.216.34', '10.0.0.5'];
        $this->post('/admin/bildirimler/deneme/1')->assertSessionHasErrors();
        Http::assertNothingSent();

        $this->addresses = ['93.184.216.34'];
        $this->post('/admin/bildirimler/deneme/1')->assertSessionHasErrors();
        Http::assertSentCount(1);

        foreach (['http://alici.example.test', 'https://127.0.0.1/', 'https://[::1]/', 'https://localhost/', 'https://a@alici.example.test/', 'https://alici.example.test:8443/', 'file:///etc/passwd'] as $url) {
            $this->draftSettings('webhook', ['url_1' => $url]);
            $this->post('/admin/ayarlar/webhook/yayin')->assertSessionHasErrors();
        }
    }

    public function test_an_incomplete_address_is_published_but_gets_nothing(): void
    {
        Http::fake();
        $this->open([Event::Published]);
        $this->publishSettings('webhook', ['url_1' => null, 'enabled_2' => true]);
        $this->inPanel();
        $this->page('Yeni sayfa', 'yeni-sayfa');
        $this->post('/admin/bildirimler/deneme/1')->assertSessionHasErrors();
        Http::assertNothingSent();
    }

    public function test_only_the_live_installation_sends(): void
    {
        Http::fake();
        $this->open([Event::Published], live: false);
        $this->inPanel()->post('/admin/bildirimler/deneme/1')->assertSessionHas('durum');
        $this->assertSame('yerel', WebhookDelivery::query()->sole()->status);
        $this->post('/admin/bildirimler/deneme/2')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_only_the_administrator_reaches_the_screens_and_the_key_stays_secret(): void
    {
        $this->open([Event::Published], live: false);
        $this->actingAs($this->editor(), 'twill_users');
        $this->get('/admin/bildirimler')->assertForbidden();
        $this->post('/admin/bildirimler/deneme/1')->assertForbidden();
        $this->get('/admin/ayarlar/webhook')->assertForbidden();

        $this->inPanel();
        $page = $this->get('/admin/ayarlar/webhook')->assertOk();
        $this->assertStringNotContainsString(self::KEY, $page->getContent().json_encode([SettingLog::all(), SettingVersion::all(), app(Package::class)->export()]));
        $this->assertStringNotContainsString('alici.example.test', json_encode(app(Package::class)->export()));
    }

    private function form(): Form
    {
        return Form::query()->where('published', true)->firstOrFail();
    }
}
