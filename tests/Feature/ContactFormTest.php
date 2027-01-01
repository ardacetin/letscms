<?php

namespace Tests\Feature;

use App\Mail\FormMessage;
use App\Models\Form;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Support\MakesContent;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use MakesContent;

    private const VALID = ['alan_1' => 'Deneme Kişisi', 'alan_2' => 'deneme@example.test', 'alan_3' => 'Merhaba, bu bir deneme mesajıdır.', 'locale' => 'tr'];

    private Form $form;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->form = Form::query()->sole();
        $this->url = "/form/{$this->form->id}";
        $this->page('İletişim', 'iletisim', ['template' => 'contact', 'form_id' => $this->form->id]);
    }

    public function test_sends_to_the_configured_recipient_and_reports_success(): void
    {
        $this->from('/iletisim')->post($this->url, self::VALID + ['to' => 'baska@example.test'])
            ->assertRedirect("/iletisim#form-{$this->form->id}")
            ->assertSessionHas('form_status', [$this->form->id => 'sent']);

        Mail::assertSentCount(1);
        Mail::assertSent(FormMessage::class, fn (FormMessage $mail) => $mail->hasTo('alici@example.test')
            && $mail->hasReplyTo('deneme@example.test')
            && str_contains($mail->render(), self::VALID['alan_3']));

        $this->withSession(['form_status' => [$this->form->id => 'sent']])->get('/iletisim')->assertSee(__('site.contact.success'));
    }

    public function test_invalid_input_is_rejected_with_turkish_messages(): void
    {
        $this->from('/iletisim')->followingRedirects()
            ->post($this->url, ['alan_1' => '', 'alan_2' => 'gecersiz', 'alan_3' => 'kısa', 'locale' => 'tr'])
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="gecersiz"', false)
            ->assertSee(__('site.contact.invalid'))
            ->assertDontSee('validation.');

        Mail::assertNothingSent();
    }

    public function test_line_breaks_in_the_name_are_rejected(): void
    {
        $this->post($this->url, ['alan_1' => "A\r\nBcc: x@example.test"] + self::VALID)->assertSessionHasErrors('alan_1', errorBag: "form-{$this->form->id}");
        Mail::assertNothingSent();
    }

    public function test_csrf_token_is_required(): void
    {
        // Laravel testlerde CSRF denetimini atlar; gerçek davranış için ortam değiştirilir.
        $this->app['env'] = 'local';

        $this->post($this->url, self::VALID)->assertStatus(419);
        Mail::assertNothingSent();
    }

    public function test_request_limit(): void
    {
        config(['site.contact.rate_limit' => 2]);

        $this->post($this->url, self::VALID)->assertRedirect();
        $this->post($this->url, self::VALID)->assertRedirect();
        $this->post($this->url, self::VALID)->assertTooManyRequests();
        Mail::assertSentCount(2);
    }

    public function test_missing_recipient_fails_visibly(): void
    {
        $this->form->update(['recipients' => '']);

        $this->post($this->url, self::VALID)->assertSessionHas('form_status', [$this->form->id => 'failed']);
        Mail::assertNothingSent();
    }

    public function test_message_is_never_logged_when_mail_fails(): void
    {
        Mail::shouldReceive('purge', 'extend');
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP: '.self::VALID['alan_3']));
        Log::spy();
        $this->form->update(['options' => ['no_store' => true]]);

        $this->post($this->url, self::VALID)->assertSessionHas('form_status', [$this->form->id => 'failed']);

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $text, array $context) => ! str_contains($text.json_encode($context), self::VALID['alan_3'])
        );
    }

    public function test_unpublished_form_accepts_nothing(): void
    {
        $this->form->update(['published' => false]);

        $this->post($this->url, self::VALID)->assertNotFound();
        $this->get('/iletisim')->assertOk()->assertDontSee('method="post"', false);
    }

    /** Yönetici yeni alan ekler, zorunluluğu değiştirir ve ikinci bir form kurar. */
    public function test_admin_edits_the_form_and_creates_a_new_one_from_the_panel(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $fields = [
            ['id' => 1, 'type' => 'ad', 'label' => ['tr' => 'Adınız'], 'required' => true],
            ['id' => 2, 'type' => 'liste', 'label' => ['tr' => 'Konu'], 'choices' => ['tr' => "Öneri\nŞikâyet"], 'required' => true],
            ['id' => 3, 'type' => 'onay', 'label' => ['tr' => 'Aydınlatma metnini okudum'], 'required' => true],
        ];
        $payload = ['title' => 'Başvuru', 'published' => true, 'recipients' => "bir@example.test\niki@example.test", 'repeaters' => ['fields' => $fields], 'success' => ['tr' => 'Başvurunuz bize ulaştı.']];

        $this->putJson("/admin/forms/{$this->form->id}", $payload)->assertOk();
        $this->get('/iletisim')->assertOk()->assertSee('Aydınlatma metnini okudum')->assertDontSee('type="email"', false);

        $this->post($this->url, ['alan_1' => 'Derya', 'alan_2' => 'Uydurma', 'alan_3' => '1'])->assertSessionHasErrors('alan_2', errorBag: "form-{$this->form->id}");
        $this->post($this->url, ['alan_1' => 'Derya', 'alan_2' => 'Öneri', 'alan_3' => '1'])->assertSessionHas('form_status');
        Mail::assertSent(FormMessage::class, fn (FormMessage $mail) => $mail->hasTo('bir@example.test') && $mail->hasTo('iki@example.test') && str_contains($mail->render(), 'Öneri'));
        $this->withSession(['form_status' => [$this->form->id => 'sent']])->get('/iletisim')->assertSee('Başvurunuz bize ulaştı.');

        $this->postJson('/admin/forms', ['title' => 'İkinci form', 'published' => false])->assertOk();
        $this->assertDatabaseHas('forms', ['title' => 'İkinci form']);
        $this->putJson("/admin/forms/{$this->form->id}", ['recipients' => 'gecersiz'] + $payload)->assertUnprocessable();
    }
}
