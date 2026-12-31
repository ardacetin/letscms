<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Support\MakesContent;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use MakesContent;

    private const VALID = ['name' => 'Deneme Kişisi', 'email' => 'deneme@example.test', 'message' => 'Merhaba, bu bir deneme mesajıdır.'];

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->page('İletişim', 'iletisim', ['template' => 'contact']);
    }

    public function test_sends_to_the_configured_recipient_and_reports_success(): void
    {
        $this->from('/iletisim')->post('/form/iletisim', self::VALID + ['to' => 'baska@example.test'])
            ->assertRedirect('/iletisim#iletisim-formu')
            ->assertSessionHas('contact_status', 'sent');

        Mail::assertSentCount(1);
        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail) => $mail->hasTo('alici@example.test')
            && $mail->hasReplyTo('deneme@example.test')
            && str_contains($mail->render(), self::VALID['message']));

        $this->withSession(['contact_status' => 'sent'])->get('/iletisim')->assertSee(__('site.contact.sent'));
    }

    public function test_invalid_input_is_rejected_with_turkish_messages(): void
    {
        $this->from('/iletisim')->followingRedirects()
            ->post('/form/iletisim', ['name' => '', 'email' => 'gecersiz', 'message' => 'kısa'])
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="gecersiz"', false)
            ->assertSee(__('site.contact.invalid'))
            ->assertDontSee('validation.');

        Mail::assertNothingSent();
    }

    public function test_line_breaks_in_the_name_are_rejected(): void
    {
        $this->post('/form/iletisim', ['name' => "A\r\nBcc: x@example.test"] + self::VALID)->assertSessionHasErrors('name');
        Mail::assertNothingSent();
    }

    public function test_csrf_token_is_required(): void
    {
        // Laravel testlerde CSRF denetimini atlar; gerçek davranış için ortam değiştirilir.
        $this->app['env'] = 'local';

        $this->post('/form/iletisim', self::VALID)->assertStatus(419);
        Mail::assertNothingSent();
    }

    public function test_request_limit(): void
    {
        config(['site.contact.rate_limit' => 2]);

        $this->post('/form/iletisim', self::VALID)->assertRedirect();
        $this->post('/form/iletisim', self::VALID)->assertRedirect();
        $this->post('/form/iletisim', self::VALID)->assertTooManyRequests();
        Mail::assertSentCount(2);
    }

    public function test_missing_recipient_fails_visibly(): void
    {
        config(['site.contact.recipient' => null]);

        $this->post('/form/iletisim', self::VALID)->assertSessionHas('contact_status', 'failed');
        Mail::assertNothingSent();
    }

    public function test_message_is_never_logged_when_mail_fails(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP: '.self::VALID['message']));
        Log::spy();

        $this->post('/form/iletisim', self::VALID)->assertSessionHas('contact_status', 'failed');

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $text, array $context) => ! str_contains($text.json_encode($context), self::VALID['message'])
        );
    }
}
