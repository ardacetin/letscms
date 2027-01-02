<?php

namespace Tests\Feature;

use App\Mail\Services\MailServiceException;
use App\Mail\Services\SesTransport;
use App\Models\Form;
use App\Models\FormEntry;
use App\Repositories\FormRepository;
use App\Settings\MailTransport;
use App\Settings\Runtime;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden seçilen gönderim servisi. Servislerin yerine sahte yanıt konur; gerçek istek çıkmaz. */
class MailServiceTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const KEY = 'cok-gizli-anahtar-7314';

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function services(): array
    {
        return [
            'resend' => [['provider' => 'resend', 'resend_key' => self::KEY], 'https://api.resend.com/emails'],
            'unosend' => [['provider' => 'unosend', 'unosend_key' => self::KEY], 'https://api.unosend.co/emails'],
            'ses' => [['provider' => 'ses', 'ses_region' => 'eu-west-1', 'ses_key_id' => 'AKIAIOSFODNN7EXAMPLE', 'ses_secret' => self::KEY], 'https://email.eu-west-1.amazonaws.com/v2/email/outbound-emails'],
        ];
    }

    private function choose(array $content): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('eposta', $content + ['from_address' => 'site@example.test', 'from_name' => 'Kıyı Vakfı'])->assertOk();
        $this->publish('eposta')->assertSessionHasNoErrors();
    }

    private function goLive(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->withSession(['_token' => 'canli'])->withHeader('X-CSRF-TOKEN', 'canli');
        app(Runtime::class)->refresh();
    }

    private function contactForm(): Form
    {
        return app(FormRepository::class)->createContactForm('alici@example.test');
    }

    private function submit(Form $form)
    {
        return $this->post("/form/$form->id", ['alan_1' => 'Deniz Kaya', 'alan_2' => 'deniz@example.test', 'alan_3' => 'Merhaba, bilgi almak istiyorum.', 'locale' => 'tr']);
    }

    public function test_a_live_site_without_a_mail_account_says_so(): void
    {
        $server = fn (array $smtp) => config(['mail.server_default' => 'smtp', 'mail.mailers.smtp' => $smtp + ['transport' => 'smtp', 'url' => null, 'host' => '127.0.0.1', 'port' => '587', 'username' => null, 'password' => null]]);
        $warning = 'Site şu an e-posta gönderemiyor';
        $server([]);

        // Canlı olmayan kurulum zaten e-posta göndermez; uyarı çıkmaz.
        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users')->get('/admin')->assertOk()->assertDontSee($warning);

        $this->goLive();
        $this->get('/admin')->assertOk()->assertSee($warning);
        $this->artisan('site:check')->expectsOutputToContain('gönderim hesabı tanımlı değil');
        $this->assertStringContainsString('hesabı tanımlı değil', implode(app(SectionRegistry::class)->find('eposta')->notices(app(Settings::class)->live('eposta'), fn () => [])));
        $this->actingAs($this->editor(), 'twill_users')->get('/admin')->assertOk()->assertDontSee($warning);

        foreach ([['host' => 'smtp.example.test'], ['username' => 'site'], ['port' => '25'], ['url' => 'smtp://smtp.example.test']] as $smtp) {
            $server($smtp);
            $this->assertTrue(app(MailTransport::class)->ready(), json_encode($smtp));
        }

        $server([]);
        $this->actingAs($admin, 'twill_users');
        $this->save('eposta', ['provider' => 'smtp', 'smtp_host' => 'smtp.example.test'])->assertOk();
        $this->assertFalse(app(MailTransport::class)->ready());
        $this->publish('eposta')->assertSessionHasNoErrors();
        $this->assertTrue(app(MailTransport::class)->ready());
        $this->get('/admin')->assertOk()->assertDontSee($warning);
    }

    #[DataProvider('services')]
    public function test_a_form_goes_through_the_service_chosen_in_the_panel(array $content, string $url): void
    {
        Http::preventStrayRequests();
        Http::fake([$url => Http::response(['id' => '1'])]);
        $form = $this->contactForm();

        // Taslak gönderimi değiştirmez; yayımlanınca servis devreye girer.
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('eposta', $content + ['from_address' => 'site@example.test', 'from_name' => 'Kıyı Vakfı'])->assertOk();
        $this->goLive();
        $this->assertNull(app(MailTransport::class)->service());
        $this->app->detectEnvironment(fn () => 'testing');
        $this->publish('eposta')->assertSessionHasNoErrors();
        $this->goLive();
        $this->submit($form)->assertSessionHas('form_status', [$form->id => 'sent']);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($content, $url) {
            if ($content['provider'] === 'ses') {
                $raw = base64_decode($request['Content']['Raw']['Data']);

                return $request->url() === $url
                    && $request['Destination'] === ['ToAddresses' => ['alici@example.test']]
                    && str_contains($raw, 'Reply-To: Deniz Kaya <deniz@example.test>')
                    && ! str_contains($request->body().json_encode($request->headers()), self::KEY)
                    && $request->header('Authorization')[0] === SesTransport::authorization('eu-west-1', 'AKIAIOSFODNN7EXAMPLE', self::KEY, 'email.eu-west-1.amazonaws.com', '/v2/email/outbound-emails', $request->body(), $request->header('X-Amz-Date')[0]);
            }

            return $request->url() === $url
                && $request->hasHeader('Authorization', 'Bearer '.self::KEY)
                && $request['to'] === ['alici@example.test']
                && str_contains($request['from'], '<site@example.test>')
                && str_contains($request['reply_to'], 'deniz@example.test')
                && str_contains($request['text'], 'bilgi almak istiyorum')
                && ($content['provider'] !== 'unosend' || $request['tracking'] === ['open' => false, 'click' => false]);
        });
    }

    /** Beklenen imza AWS'nin kendi kütüphanesiyle (botocore) üretildi. */
    public function test_the_ses_signature_matches_the_official_library(): void
    {
        $this->assertStringEndsWith(
            'Signature=ffbb610417696c3bde4db4383c50a3f017d78c06e3bd067a6f42effb8e316903',
            SesTransport::authorization('eu-central-1', 'AKIAIOSFODNN7EXAMPLE', 'ornek/gizli+deger', 'email.eu-central-1.amazonaws.com', '/v2/email/outbound-emails', '{"a":1}', '20260102T030405Z'),
        );
    }

    public function test_hidden_recipients_stay_hidden_and_attachments_are_carried(): void
    {
        Http::fake(['api.resend.com/*' => Http::response(['id' => '1'])]);
        $this->choose(self::services()['resend'][0]);
        $this->goLive();
        Mail::raw('Ek var.', fn (Message $message) => $message->to('bir@example.test')->bcc('gizli@example.test')->subject('Ek')->attachData('içerik', 'ek.txt', ['mime' => 'text/plain']));

        Http::assertSent(fn (Request $request) => $request['to'] === ['bir@example.test'] && $request['bcc'] === ['gizli@example.test']
            && $request['attachments'] === [['filename' => 'ek.txt', 'content' => base64_encode('içerik'), 'content_type' => 'text/plain']]);
    }

    public function test_ses_receives_addresses_it_can_read(): void
    {
        Http::fake(['email.eu-west-1.amazonaws.com/*' => Http::response(['MessageId' => '1'])]);
        $this->choose(self::services()['ses'][0]);
        $this->goLive();
        Mail::raw('Merhaba', fn (Message $message) => $message->to('bilgi@örnek.example', 'Şule Işık')->subject('Deneme'));

        Http::assertSent(fn (Request $request) => $request['FromEmailAddress'] === 'site@example.test' && $request['Destination']['ToAddresses'] === ['bilgi@xn--rnek-4qa.example']);
    }

    public function test_a_refused_message_is_reported_without_leaking_the_answer(): void
    {
        Http::fake(['api.resend.com/*' => Http::response(['message' => 'alici@example.test reddedildi'], 403)]);
        $form = $this->contactForm();
        $this->choose(self::services()['resend'][0]);
        $this->goLive();
        Log::spy();

        $this->submit($form)->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertFalse(FormEntry::query()->sole()->mailed, 'Yanıt panelde kalır ve gönderilemedi diye işaretlenir.');
        Log::shouldHaveReceived('error')->once()->withArgs(fn (string $text, array $context) => $context === ['form' => $form->id, 'exception' => MailServiceException::class]);

        $this->post('/admin/eposta-dene')->assertSessionHasErrors(['sina' => 'Resend anahtarı veya gönderici adresini kabul etmedi (yanıt kodu 403). Anahtarın gönderim yetkisini ve alan adının serviste doğrulandığını denetleyin.']);
    }

    public function test_nothing_is_sent_when_the_site_is_not_live(): void
    {
        Http::fake();
        $form = $this->contactForm();
        $this->choose(self::services()['ses'][0]);
        $this->submit($form)->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->post('/admin/eposta-dene')->assertSessionHas('durum', 'Bu kurulum canlı değil; e-posta hazırlandı ama gönderilmedi.');

        Http::assertNothingSent();
        $this->assertSame('array', config('mail.default'));
    }

    /** Bilgisi eksik servis yayını durdurmaz; iletiler tamamlanana kadar sunucunun kendi ayarıyla gider. */
    #[DataProvider('services')]
    public function test_an_incomplete_service_is_not_used(array $content, string $url): void
    {
        Http::fake();
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('eposta', ['provider' => $content['provider'], 'intro' => ['tr' => 'Yeni giriş']], type: 'yayinla')->assertOk()->assertJsonPath('variant', 'warning');
        $this->assertSame('Yeni giriş', app(Settings::class)->live('eposta')['intro']['tr']);

        $this->goLive();
        $this->assertSame(config('mail.server_default'), config('mail.default'));
        Http::assertNothingSent();
    }

    public function test_keys_are_encrypted_and_never_shown(): void
    {
        $this->choose(['resend_key' => self::KEY] + self::services()['ses'][0]);

        foreach (['setting_sections', 'setting_versions', 'setting_logs', 'setting_secrets'] as $table) {
            $this->assertStringNotContainsString(self::KEY, json_encode($this->app['db']->table($table)->get()), $table);
        }

        foreach (['/admin/ayarlar/eposta', '/admin/ayarlar/eposta/yayin', '/admin/gecmis', '/admin/genel-bakis'] as $url) {
            $this->get($url)->assertDontSee(self::KEY);
        }
    }

    public function test_an_smtp_account_saved_before_the_services_existed_keeps_working(): void
    {
        $old = ['smtp_enabled' => true, 'smtp_host' => 'smtp.example.test', 'smtp_port' => 465, 'smtp_encryption' => 'ssl', 'from_address' => 'site@example.test'];
        $this->app['db']->table('setting_sections')->where('key', 'eposta')->update(['live' => json_encode($old)]);
        $this->goLive();

        $this->assertSame('SMTP', app(MailTransport::class)->service());
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertSame('smtps://smtp.example.test', (string) $transport);

        $section = app(SectionRegistry::class)->find('eposta');
        $this->assertSame('sunucu', $section->complete(['smtp_enabled' => false, 'smtp_host' => 'smtp.example.test'])['provider']);
    }
}
