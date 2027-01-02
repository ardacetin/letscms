<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use App\Models\SettingLog;
use App\Models\TwoFactorLogin;
use App\Settings\Package;
use App\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use MakesContent, ManagesSettings, RefreshDatabase;

    private const SCREEN = '/admin/iki-asamali-giris';

    private const CHECK = '/admin/giris-dogrula';

    private string $password;

    public function test_setup_needs_password_and_code_then_sign_in_asks_for_it(): void
    {
        // Kod 30 saniyede bir değişir; test sınıra denk gelirse "aynı kod" aynı kalmaz.
        $this->freezeTime();
        $user = $this->withPassword($this->editor());
        $this->login($user)->assertRedirect();
        $this->get('/admin')->assertOk()->assertSee('İki aşamalı giriş');

        $page = $this->get(self::SCREEN)->assertOk()->assertSee('<svg', false)->assertDontSee('Sıfırla');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $secret = TwoFactorLogin::query()->sole()->secret;
        $this->assertStringContainsString($secret, str_replace(' ', '', $page->getContent()));

        $this->post(self::SCREEN, ['kod' => $this->otp($secret), 'parola' => 'yanlis'])->assertSessionHasErrors('kod');
        $this->post(self::SCREEN, ['kod' => '000000', 'parola' => $this->password])->assertSessionHasErrors('kod');
        $this->assertNull(TwoFactorLogin::query()->sole()->confirmed_at);

        $codes = $this->codes($this->post(self::SCREEN, ['kod' => $this->otp($secret), 'parola' => $this->password])->assertOk());
        $this->assertCount(8, $codes);
        $this->get('/admin/pages')->assertOk();
        $this->get(self::SCREEN)->assertOk()->assertDontSee($codes[0])->assertDontSee('<svg class', false)->assertSee('Kalan yedek kod: 8');

        // Veritabanında ne anahtar ne yedek kod düz durur.
        $row = json_encode(TwoFactorLogin::query()->toBase()->get());
        $this->assertStringNotContainsString($secret, $row);
        $this->assertStringNotContainsString($codes[0], $row);

        $this->post('/admin/logout');
        $this->login($user);
        foreach (['/admin', '/admin/pages', '/admin/users/'.$user->id.'/edit', self::SCREEN, '/admin/login'] as $path) {
            $this->get($path)->assertRedirect(self::CHECK);
        }
        $this->getJson('/admin/pages')->assertForbidden()->assertJsonPath('message', 'Önce giriş kodunuzu yazın.');
        $this->put('/admin/users/'.$user->id, ['name' => 'X', 'email' => $user->email])->assertRedirect(self::CHECK);
        $this->post(self::SCREEN.'/kapat', ['kod' => 'x'])->assertRedirect(self::CHECK);

        // Kurulumda kullanılan kod ikinci kez geçmez, sonraki geçer.
        $this->get('/admin/articles')->assertRedirect(self::CHECK);
        $this->get(self::CHECK)->assertOk()->assertSee('Giriş kodu');
        $this->post(self::CHECK, ['kod' => $this->otp($secret)])->assertSessionHasErrors('kod');
        $this->travel(30)->seconds();
        $this->post(self::CHECK, ['kod' => $this->otp($secret)])->assertRedirect(url('/admin/articles'));
        $this->get('/admin/articles')->assertOk();
    }

    public function test_tries_are_limited_and_a_recovery_code_works_once(): void
    {
        $user = $this->withPassword($this->editor());
        [$secret, $codes] = $this->setUp2fa($user);

        $this->login($user);
        $this->post(self::CHECK, ['kod' => strtoupper(str_replace('-', ' ', $codes[2]))])->assertRedirect();
        $this->get('/admin/pages')->assertOk();
        $this->post('/admin/logout');

        $this->login($user);
        $this->post(self::CHECK, ['kod' => $codes[2]])->assertSessionHasErrors('kod');
        foreach (range(1, 4) as $try) {
            $this->post(self::CHECK, ['kod' => '00000'.$try])->assertSessionHasErrors('kod');
        }

        $this->travel(60)->seconds();
        $this->post(self::CHECK, ['kod' => $this->otp($secret)])->assertSessionHasErrors(['kod' => 'Çok fazla deneme yapıldı. 14 dakika sonra yeniden deneyin.']);
        $this->travel(15)->minutes();
        $this->post(self::CHECK, ['kod' => $this->otp($secret)])->assertRedirect();
        $this->get('/admin/pages')->assertOk();
    }

    public function test_password_reset_link_does_not_skip_the_code(): void
    {
        $user = $this->withPassword($this->editor());
        $this->setUp2fa($user);

        $token = Password::broker('twill_users')->createToken($user);
        $this->post('/admin/password/reset', ['token' => $token, 'email' => $user->email, 'password' => 'Yeni-Parola-2468', 'password_confirmation' => 'Yeni-Parola-2468']);
        $this->assertAuthenticatedAs($user, 'twill_users');
        $this->get('/admin/pages')->assertRedirect(self::CHECK);
    }

    public function test_new_recovery_codes_and_turning_off_need_a_code(): void
    {
        $user = $this->withPassword($this->editor());
        [$secret] = $this->setUp2fa($user);
        $this->login($user);
        $this->post(self::CHECK, ['kod' => $this->otp($secret)]);

        $this->putJson("/admin/users/$user->id", ['name' => 'Editör', 'email' => $user->email])->assertOk();
        $this->post(self::SCREEN.'/kapat', ['kod' => '123456'])->assertSessionHasErrors('kod');
        $this->assertNotNull(TwoFactorLogin::query()->sole()->confirmed_at);

        $this->travel(30)->seconds();
        $this->assertCount(8, $this->codes($this->post(self::SCREEN.'/yedek-kodlar', ['kod' => $this->otp($secret)])->assertOk()));
        $this->travel(30)->seconds();
        $this->post(self::SCREEN.'/kapat', ['kod' => $this->otp($secret)])->assertRedirect(self::SCREEN);
        $this->assertSame(0, TwoFactorLogin::query()->count());
        $this->get('/admin/pages')->assertOk();
    }

    public function test_only_an_administrator_resets_someone_else(): void
    {
        $editor = $this->editor();
        $admin = $this->admin();
        $this->setUp2fa($this->withPassword($editor));
        $this->setUp2fa($this->withPassword($admin));

        $manager = User::query()->forceCreate(['name' => 'Yönetici', 'email' => 'yonetici@example.test', 'role' => 'ADMIN', 'language' => 'tr', 'published' => true, 'registered_at' => now(), 'password' => 'x']);
        $viewer = User::query()->forceCreate(['name' => 'Gören', 'email' => 'goren@example.test', 'role' => 'PUBLISHER', 'language' => 'tr', 'published' => true, 'registered_at' => now(), 'password' => 'x']);

        $this->actingAs($viewer, 'twill_users')->delete(self::SCREEN.'/'.$editor->id)->assertForbidden();
        $this->actingAs($manager, 'twill_users')->delete(self::SCREEN.'/'.$admin->id)->assertForbidden();
        $this->delete(self::SCREEN.'/'.$manager->id)->assertForbidden();
        $this->assertSame(2, TwoFactorLogin::query()->count());

        $this->get(self::SCREEN)->assertOk()->assertSee('Sıfırla');
        $this->delete(self::SCREEN.'/'.$editor->id)->assertRedirect(self::SCREEN);
        $this->assertNull(TwoFactorLogin::query()->firstWhere('user_id', $editor->id));

        $log = json_encode(SettingLog::query()->get(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('iki-asama-sifirla', $log);

        $this->artisan('site:reset-2fa', ['email' => $admin->email])->assertSuccessful();
        $this->artisan('site:reset-2fa', ['email' => 'yok@example.test'])->assertFailed();
        $this->assertNull(TwoFactorLogin::query()->firstWhere('user_id', $admin->id));
    }

    public function test_requirement_waits_for_publication_and_can_be_undone(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();
        $this->actingAs($admin, 'twill_users');

        $this->draftSettings('giris-guvenligi', ['two_factor' => 'yoneticiler']);
        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/ayarlar/giris-guvenligi/yayin')->assertOk()->assertSee('Telefonunuz yanınızda olsun');

        $this->publishSettings('giris-guvenligi', ['two_factor' => 'yoneticiler']);
        $this->get('/admin/pages')->assertRedirect(self::SCREEN);
        $this->getJson('/admin/pages')->assertForbidden();
        $this->get(self::SCREEN)->assertOk()->assertSee('zorunlu');
        $this->actingAs($editor, 'twill_users')->get('/admin/pages')->assertOk();

        $this->actingAs($admin, 'twill_users');
        TwoFactorLogin::query()->delete();
        $this->publishSettings('giris-guvenligi', ['two_factor' => 'herkes']);
        $this->actingAs($editor, 'twill_users')->get('/admin/pages')->assertRedirect(self::SCREEN);

        $this->publishSettings('giris-guvenligi', ['two_factor' => 'istege-bagli']);
        $this->get('/admin/pages')->assertOk();

        // Kural ve anahtar başka siteye taşınan pakete girmez.
        $this->assertStringNotContainsString('two_factor', json_encode(app(Package::class)->export()));
        $this->assertSame('istege-bagli', app(Settings::class)->live('giris-guvenligi')['two_factor']);
    }

    public function test_maintenance_page_stays_closed_until_the_code_is_entered(): void
    {
        $this->page('Ana sayfa', 'ana', ['template' => 'home']);
        $user = $this->withPassword($this->editor());
        [$secret] = $this->setUp2fa($user);
        $this->publishSettings('genel', ['maintenance' => true]);

        $this->login($user);
        $this->get('/')->assertStatus(503);
        $this->post(self::CHECK, ['kod' => $this->otp($secret)]);
        $this->get('/')->assertOk();
    }

    private function withPassword(User $user): User
    {
        $this->password = 'P-'.str()->random(20);
        $user->forceFill(['password' => Hash::make($this->password)])->save();

        return $user;
    }

    private function login(User $user)
    {
        return $this->post('/admin/login', ['email' => $user->email, 'password' => $this->password]);
    }

    /** @return array{string, list<string>} */
    private function setUp2fa(User $user): array
    {
        $this->login($user);
        $this->get(self::SCREEN)->assertOk();
        $secret = TwoFactorLogin::query()->firstWhere('user_id', $user->id)->secret;
        $codes = $this->codes($this->post(self::SCREEN, ['kod' => $this->otp($secret), 'parola' => $this->password])->assertOk());
        $this->post('/admin/logout');
        $this->travel(30)->seconds();

        return [$secret, $codes];
    }

    private function otp(string $secret): string
    {
        return (new Google2FA)->oathTotp($secret, intdiv(now()->getTimestamp(), 30));
    }

    /** @return list<string> */
    private function codes($response): array
    {
        preg_match_all('/<code>([a-z2-7]{4}(?:-[a-z2-7]{4}){3})<\/code>/', $response->getContent(), $found);

        return $found[1];
    }
}
