<?php

namespace Tests\Feature;

use A17\Twill\Notifications\Reset;
use App\Api\Scope;
use App\Enums\PanelArea;
use App\Install\Installation;
use App\Models\ApiKey;
use App\Models\Article;
use App\Models\Page;
use App\Models\WebhookDelivery;
use App\Panel\EditGuard;
use App\Repositories\PageRepository;
use App\Settings\MailTransport;
use App\Settings\Runtime;
use App\Settings\Secrets;
use App\Settings\Sections\Mail;
use App\Settings\Settings;
use App\Support\RichText;
use App\Webhook\Outbox;
use App\Webhook\Sender;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Güvenlik ve kod denetiminde bulunan hataların geri gelmemesi için. */
class AuditTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private function allow(array $rights): void
    {
        $this->publishSettings('yetkiler', array_combine(array_map(fn (string $area) => "publisher_$area", array_keys($rights)), $rights));
    }

    private function pageForm(string $title, array $more = []): array
    {
        return $more + ['title' => ['tr' => $title], 'slug' => ['tr' => 'yeni-'.str($title)->slug()], 'template' => 'standard', 'published' => false, 'languages' => [['value' => 'tr', 'published' => true]]];
    }

    // Yetki

    public function test_editor_cannot_become_an_administrator_through_the_address(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor, 'twill_users');
        $profile = ['name' => 'Yeni ad', 'email' => $editor->email, 'language' => 'tr'];

        $this->putJson("/admin/users/$editor->id?role=ADMIN", $profile)->assertStatus(400);
        $this->put("/admin/users/$editor->id?role=ADMIN", $profile)->assertStatus(400);
        $this->putJson("/admin/users/$editor->id", $profile + ['role' => 'ADMIN', 'published' => true])->assertOk();

        $this->assertSame(['PUBLISHER', 'Yeni ad'], [$editor->refresh()->role, $editor->name]);
        $this->assertSame($editor->id, auth('twill_users')->id());

        // Denetleyiciye ulaşan başka bir yol olsa da model rolü değiştirmez.
        $editor->fill(['role' => 'ADMIN'])->save();
        $this->assertSame('PUBLISHER', $editor->refresh()->role);
    }

    public function test_the_checked_record_is_the_changed_record(): void
    {
        $this->allow(['icerik' => ['gor', 'duzenle']]);
        $live = $this->page('Yayında', 'yayinda');
        $draft = $this->page('Taslak', 'taslak', ['published' => false]);
        $this->actingAs($this->editor(), 'twill_users');

        foreach ([
            fn () => $this->putJson("/admin/pages/publish?id=$draft->id", ['id' => $live->id, 'active' => true]),
            fn () => $this->postJson("/admin/pages/bulkDelete?ids=$draft->id", ['ids' => (string) $live->id]),
            fn () => $this->postJson('/admin/pages/bulkDelete', ['ids' => "{$live->id}abc"]),
            fn () => $this->putJson("/admin/pages/$draft->id?published=1", $this->pageForm('Taslak')),
            fn () => $this->putJson("/admin/pages/{$live->id}abc", $this->pageForm('Ezildi')),
        ] as $attempt) {
            $this->assertContains($attempt()->status(), [400, 403, 404, 405]);
        }

        $this->assertTrue((bool) $live->refresh()->published);
        $this->assertSame('Yayında', $live->title);
        $this->assertFalse((bool) $draft->refresh()->published);
    }

    public function test_a_new_record_cannot_be_published_without_the_right(): void
    {
        $this->allow(['icerik' => ['gor', 'duzenle']]);
        $this->actingAs($this->editor(), 'twill_users');

        foreach ([['published' => true, 'cmsSaveType' => 'draft-revision'], ['published' => '01'], ['published' => 'on']] as $trick) {
            $this->postJson('/admin/pages', $this->pageForm('Kaçak', $trick))->assertForbidden();
        }

        $this->postJson('/admin/pages', $this->pageForm('Taslak'))->assertOk();
        $this->assertSame(0, Page::query()->where('published', true)->whereHas('slugs', fn ($slugs) => $slugs->where('slug', 'like', 'yeni-%'))->count());
    }

    public function test_the_last_administrator_survives_a_bulk_close(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users');
        $this->postJson('/admin/users/bulkPublish', ['ids' => (string) $admin->id, 'publish' => false]);
        $this->assertTrue((bool) $admin->refresh()->published);
    }

    public function test_the_mail_service_stays_with_the_administrator(): void
    {
        // Parola sıfırlama iletileri bu servisten geçer.
        $this->allow([PanelArea::Forms->value => ['gor', 'duzenle', 'yayimla', 'geri-al']]);
        $this->actingAs($this->editor(), 'twill_users');
        $this->get('/admin/forms')->assertOk();
        $this->get('/admin/ayarlar/eposta')->assertForbidden();
        $this->save('eposta', ['provider' => 'resend'])->assertForbidden();
        $this->post('/admin/eposta-dene')->assertForbidden();
    }

    public function test_another_host_name_is_accepted_only_from_the_administrator(): void
    {
        $this->allow([PanelArea::General->value => ['gor', 'duzenle', 'yayimla']]);
        $save = function () {
            url()->forceRootUrl('http://baska.example.test');

            return $this->save('genel', ['base_url' => 'http://baska.example.test']);
        };

        $this->actingAs($this->editor(), 'twill_users');
        $save()->assertUnprocessable();
        $this->actingAs($this->admin(), 'twill_users');
        $save()->assertOk();
    }

    public function test_the_reset_link_ignores_the_requested_host(): void
    {
        Notification::fake();
        $admin = $this->admin();
        url()->forceRootUrl('http://saldirgan.example');
        $this->post('/admin/password/email', ['email' => $admin->email]);

        Notification::assertSentTo($admin, Reset::class, fn (Reset $mail) => str_starts_with($mail->toMail($admin)->viewData['url'], config('app.url').'/'));
    }

    public function test_deleting_a_live_password_needs_the_publishing_right(): void
    {
        $this->allow([PanelArea::Integrations->value => ['gor', 'duzenle']]);
        $id = Secrets::store('entegrasyonlar', 'mailchimp_key', 'gizli-us1');
        $this->draftSettings('entegrasyonlar', ['mailchimp_key' => $id]);
        $this->actingAs($this->editor(), 'twill_users');

        $this->get('/admin/ayarlar/entegrasyonlar')->assertOk()->assertDontSee('Kayıtlı değeri sil');
        $this->post('/admin/ayarlar/entegrasyonlar/gizli/mailchimp_key/sil')->assertForbidden();
        $this->assertDatabaseCount('setting_secrets', 1);
    }

    // Ayarlar

    public function test_a_stored_password_is_not_sent_to_a_new_server(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $smtp = ['provider' => 'smtp', 'smtp_host' => 'smtp.example.test', 'smtp_username' => 'site', 'from_address' => 'site@example.test'];
        $this->save('eposta', $smtp + ['smtp_password' => 'eski-parola'])->assertOk();
        $this->publish('eposta')->assertSessionHasNoErrors();

        $this->save('eposta', ['smtp_host' => 'baska.example.test'])->assertOk();
        $this->assertNull(app(Settings::class)->draft('eposta')['smtp_password']);
        $this->publish('eposta')->assertSessionHasNoErrors();
        $this->assertSame('Parola', Mail::missing(app(Settings::class)->live('eposta')));

        $this->save('eposta', ['smtp_host' => 'baska.example.test', 'smtp_password' => 'yeni-parola'])->assertOk();
        $this->publish('eposta')->assertSessionHasNoErrors();
        $this->assertSame('yeni-parola', Secrets::reveal(app(Settings::class)->live('eposta')['smtp_password']));
    }

    public function test_a_deleted_key_counts_as_missing(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->publishSettings('eposta', ['provider' => 'resend', 'resend_key' => 999, 'from_address' => 'site@example.test']);
        $this->assertSame('Resend API anahtarı', Mail::missing(app(Settings::class)->live('eposta')));
    }

    public function test_every_settings_button_refuses_a_stale_screen(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->publishSettings('genel', ['phone' => '0212 111 11 11']);
        $this->draftSettings('genel', ['phone' => '0212 222 22 22']);
        $stale = EditGuard::sign('ayar:genel', '');
        EditGuard::touch('ayar:genel');

        foreach (['taslak-sil', 'varsayilan', 'yayin', 'surum/1'] as $action) {
            $this->post("/admin/ayarlar/genel/$action$stale")->assertSessionHasErrors('yayin');
        }

        $this->assertSame('0212 222 22 22', app(Settings::class)->draft('genel')['phone']);
        $this->get('/admin/ayarlar/genel/yayin')->assertSee('acilis=', false);
    }

    public function test_sections_published_together_must_be_the_reviewed_ones(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->draftSettings('genel', ['phone' => '0212 222 22 22']);
        $this->draftSettings('seo', ['title_pattern' => ['tr' => '{baslik}, {site}']]);
        $seen = EditGuard::version('ayar:seo');
        EditGuard::touch('ayar:seo');

        $this->post('/admin/ayarlar/genel/yayin', ['birlikte' => ['seo'], 'surumler' => ['seo' => $seen]])->assertSessionHasErrors('yayin');
        $this->assertNotNull(app(Settings::class)->draft('genel'));
        $this->post('/admin/ayarlar/genel/yayin', ['birlikte' => ['seo'], 'surumler' => ['seo' => $seen + 1]])->assertSessionHasNoErrors();
        app(Settings::class)->reload();
        $this->assertSame([], app(Settings::class)->drafts());
    }

    public function test_a_package_reviewed_before_a_change_is_not_applied(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $json = json_decode($this->get('/admin/ayar-paketi/indir')->streamedContent(), true);
        $json['bolumler']['gorunum']['color-brand'] = '#155a72';
        $upload = fn () => $this->post('/admin/ayar-paketi/incele', ['paket' => UploadedFile::fake()->createWithContent('p.json', json_encode($json))])->assertOk();

        $upload();
        EditGuard::touch('ayar:gorunum');
        $this->post('/admin/ayar-paketi/uygula', ['bolumler' => ['gorunum']])->assertSessionHasErrors('paket');
        $this->assertNull(app(Settings::class)->draft('gorunum'));

        $upload();
        $this->post('/admin/ayar-paketi/uygula', ['bolumler' => ['gorunum']])->assertSessionHasNoErrors();
        app(Settings::class)->reload();
        $this->assertSame('#155a72', app(Settings::class)->draft('gorunum')['color-brand']);
    }

    public function test_a_copied_environment_does_not_send_real_mail(): void
    {
        config(['mail.server_default' => 'smtp']);
        app(Runtime::class)->refresh();
        $this->assertFalse(MailTransport::sendsRealMail());
        $this->assertSame('array', config('mail.default'));
    }

    // İçerik

    public function test_publishing_from_the_list_keeps_the_written_address(): void
    {
        $page = $this->page('Uzun başlıklı sayfa', 'kisa', ['published' => false]);
        $this->actingAs($this->admin(), 'twill_users');
        $this->putJson('/admin/pages/publish', ['id' => $page->id, 'active' => false])->assertOk();
        $this->get('/kisa')->assertOk();
        $this->get('/uzun-baslikli-sayfa')->assertNotFound();
        $this->assertSame(1, $page->slugs()->count());
    }

    public function test_a_closed_language_keeps_its_address(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda', ['title' => ['tr' => 'Hakkımızda', 'en' => 'About'], 'slug' => ['tr' => 'hakkimizda', 'en' => 'about-us']], ['tr', 'en']);
        $this->publishSettings('genel', ['languages' => ['tr']]);
        app(PageRepository::class)->update($page->id, $this->pageForm('Hakkımızda', ['slug' => ['tr' => 'hakkimizda'], 'published' => true]));
        $this->assertTrue((bool) $page->slugs()->where('locale', 'en')->where('slug', 'about-us')->value('active'));
    }

    public function test_bulk_restore_brings_the_addresses_back(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda');
        $this->actingAs($this->admin(), 'twill_users');
        $this->postJson('/admin/pages/bulkDelete', ['ids' => (string) $page->id])->assertOk();
        $this->get('/hakkimizda')->assertNotFound();
        $this->postJson('/admin/pages/bulkRestore', ['ids' => (string) $page->id])->assertOk();
        $this->get('/hakkimizda')->assertOk();
    }

    public function test_an_article_waits_for_the_chosen_moment(): void
    {
        $this->freezeTime();
        $this->page('Haberler', 'haberler', ['template' => 'news']);
        $article = $this->article('Açılış', 'acilis');
        $this->actingAs($this->admin(), 'twill_users');

        // Twill'in tarih seçicisi seçilen anı evrensel saatle gönderir.
        $this->putJson("/admin/articles/$article->id", ['type' => 'news', 'title' => ['tr' => 'Açılış'], 'slug' => ['tr' => 'acilis'], 'published' => true,
            'languages' => [['value' => 'tr', 'published' => true]], 'publish_start_date' => now('UTC')->addHour()->format('Y-m-d\TH:i:s\Z')])->assertOk();

        $this->assertSame(now()->addHour()->timestamp, $article->refresh()->publish_start_date->timestamp);
        $this->travel(59)->minutes();
        $this->get('/haberler/acilis')->assertNotFound();
        $this->travel(2)->minutes();
        $this->get('/haberler/acilis')->assertOk();
    }

    public function test_the_api_reads_a_plain_time_in_the_site_zone(): void
    {
        $this->publishSettings('api', ['api_enabled' => true]);
        $key = ApiKey::issue($this->admin(), 'Deneme', array_column(Scope::cases(), 'value'), 30)[1];
        $this->withToken($key)->postJson('/api/v1/articles', ['title' => ['tr' => 'Açılış'], 'publish_at' => '2030-01-10 12:00'])->assertCreated();
        $this->assertSame('2030-01-10 09:00:00', Article::query()->sole()->getRawOriginal('publish_start_date'));
    }

    public function test_a_reserved_address_is_refused_when_made_from_the_title(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->postJson('/admin/pages', ['slug' => ['tr' => '']] + $this->pageForm('Admin'))->assertUnprocessable();
        $this->postJson('/admin/pages', ['slug' => ['tr' => 'yoneticiler']] + $this->pageForm('Admin'))->assertOk();
    }

    public function test_editor_text_cannot_name_a_class(): void
    {
        $this->assertStringContainsString('<p>', (string) RichText::render('<p><a href="#twillInternalLink::Olmayan\Sinif#1">x</a></p>'));
    }

    public function test_bulk_edits_of_redirects_are_noticed(): void
    {
        $redirect = $this->redirectRule('/a', '/b');
        $before = EditGuard::version("redirects:$redirect->id");
        $this->actingAs($this->admin(), 'twill_users');
        $this->postJson('/admin/redirects/bulkPublish', ['ids' => (string) $redirect->id, 'publish' => false])->assertOk();
        $this->assertGreaterThan($before, EditGuard::version("redirects:$redirect->id"));
    }

    // API ve bildirimler

    public function test_an_array_upload_is_refused(): void
    {
        $this->publishSettings('api', ['api_enabled' => true]);
        $key = ApiKey::issue($this->admin(), 'Deneme', array_column(Scope::cases(), 'value'), 30)[1];
        $this->withToken($key)->post('/api/v1/media', ['file' => [UploadedFile::fake()->image('a.jpg')]], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_an_unexpected_error_does_not_block_the_queue(): void
    {
        $this->app->bind(Sender::class, fn () => new class extends Sender
        {
            public function send(string $url, ?int $secret, string $id, array $payload): array
            {
                throw new \RuntimeException('beklenmeyen');
            }
        });
        $this->publishSettings('webhook', ['enabled_1' => true, 'url_1' => 'https://alici.example.test', 'events_1' => ['content.published'], 'secret_1' => Secrets::store('webhook', 'secret_1', 'whsec_'.base64_encode('anahtar'))]);
        $this->withoutMiddleware(PreventRequestForgery::class)->app->detectEnvironment(fn () => 'production');
        $delivery = WebhookDelivery::query()->create(['message_id' => 'a', 'slot' => 1, 'event' => 'content.published', 'host' => 'x', 'payload' => [], 'status' => 'bekliyor', 'next_attempt_at' => now()]);

        app(Outbox::class)->sendDue();
        $this->assertSame([1, 'bekliyor'], [$delivery->refresh()->attempts, $delivery->status]);

        // Elle denemeden sonra sıradaki otomatik deneme unutulmaz.
        Cache::flush();
        app(Outbox::class)->retry($delivery);
        $this->assertSame($delivery->refresh()->next_attempt_at->timestamp, Cache::get('webhook-siradaki'));
    }

    // Sunucu

    public function test_a_site_run_by_an_admin_counts_as_installed(): void
    {
        $this->assertFalse(app(Installation::class)->hasAdmin());
        $this->user('ADMIN');
        $this->assertTrue(app(Installation::class)->hasAdmin());
    }

    /** Eksik doldurulan formun yazıları, sayfa yeniden açılana kadar oturum dosyasında durur. */
    public function test_session_content_is_encrypted(): void
    {
        $this->assertTrue(config('session.encrypt'));
    }
}
