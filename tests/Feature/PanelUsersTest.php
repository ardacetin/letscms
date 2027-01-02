<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\Support\MakesContent;
use Tests\TestCase;

class PanelUsersTest extends TestCase
{
    use MakesContent;

    private function invited(): User
    {
        $this->postJson('/admin/users', ['name' => 'Ayşe Örnek', 'email' => 'ayse@example.com', 'role' => 'PUBLISHER'])->assertOk();

        return User::query()->where('email', 'ayse@example.com')->firstOrFail();
    }

    /** E-posta servisi henüz bağlanmamış site. */
    private function breakMail(): void
    {
        Mail::extend('bozuk', fn () => new class extends AbstractTransport
        {
            protected function doSend($message): void
            {
                throw new TransportException('ayse@example.com reddedildi');
            }

            public function __toString(): string
            {
                return 'bozuk';
            }
        });
        // Canlı olmayan kurulum her istekte "array" postacısına döner; bozuk olan odur.
        config(['mail.mailers.array' => ['transport' => 'bozuk']]);
        Mail::purge('array');
    }

    #[Test]
    public function the_roles_can_be_read_when_adding_a_user(): void
    {
        $html = html_entity_decode($this->actingAs($this->admin(), 'twill_users')->get('/admin/users')->assertOk()->getContent());

        $this->assertSame(1, preg_match('~<a17-select[^>]*name="role"[^>]*:options=\'([^\']+)\'~', $html, $found));
        $this->assertSame([
            ['value' => 'VIEWONLY', 'label' => 'Görüntüleyici'],
            ['value' => 'PUBLISHER', 'label' => 'Editör'],
            ['value' => 'ADMIN', 'label' => 'Yönetici'],
        ], json_decode($found[1], true));
        $this->assertSame('PUBLISHER', $this->invited()->role);
    }

    #[Test]
    public function a_user_is_added_even_if_the_email_cannot_be_sent(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $user = $this->invited();
        $this->breakMail();
        Log::spy();
        $form = ['name' => $user->name, 'email' => $user->email, 'role' => 'PUBLISHER', 'published' => true];

        $this->putJson("/admin/users/$user->id", $form)->assertOk()->assertSessionHas('status', fn (string $text) => str_contains($text, 'Davet e-postası gönderilemedi'));
        $this->assertTrue((bool) $user->refresh()->published);

        $this->putJson("/admin/users/$user->id", $form + ['reset_password' => true, 'new_password' => 'uzun-deneme-parolasi-7'])
            ->assertOk()->assertSessionHas('status', fn (string $text) => str_contains($text, 'Parolayı kullanıcıya siz iletin'));
        $this->assertTrue(auth('twill_users')->getProvider()->validateCredentials($user->refresh(), ['password' => 'uzun-deneme-parolasi-7']));

        Log::shouldHaveReceived('warning')->twice()->withArgs(fn (string $text, array $context) => ! str_contains($text.json_encode($context), 'ayse@'));
    }

    #[Test]
    public function an_unsent_invitation_is_never_reported_as_sent(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $user = $this->invited();
        $this->breakMail();

        $this->get(route('twill.users.resend.registrationEmail', ['user' => $user->id]))->assertRedirect()
            ->assertSessionHas('status', fn (string $text) => str_contains($text, 'gönderilemedi'));
    }

    /** Hesabını unutan kullanıcı 500 sayfası değil, ne yapacağını görür. */
    #[Test]
    public function a_reset_link_that_cannot_be_sent_is_explained(): void
    {
        $user = $this->admin();
        $this->breakMail();
        Log::spy();

        $this->from('/admin/password/reset')->post('/admin/password/email', ['email' => $user->email])
            ->assertRedirect('/admin/password/reset')->assertSessionHasErrors(['email' => __('Parola sıfırlama e-postası gönderilemedi; sitenin e-posta hesabı tanımlı değil veya çalışmıyor. Başka bir yönetici size Kullanıcılar ekranından yeni parola verebilir.')]);

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $text, array $context) => ! str_contains($text.json_encode($context), $user->email));
    }

    /** Kendi profilini kaydetmek parolayı değiştirmez. */
    #[Test]
    public function saving_a_profile_keeps_the_password(): void
    {
        $user = $this->admin();
        $user->forceFill(['password' => Hash::make('eski-parolam-2468')])->save();

        $this->actingAs($user, 'twill_users')->putJson("/admin/users/$user->id", [
            'name' => 'Yeni Ad', 'email' => $user->email, 'published' => true, 'reset_password' => false, 'new_password' => null,
        ])->assertOk();
        $this->post('/admin/logout');

        $this->assertSame('Yeni Ad', $user->refresh()->name);
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'eski-parolam-2468']);
        $this->assertAuthenticatedAs($user, 'twill_users');
    }
}
