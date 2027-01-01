<?php

namespace Tests\Feature;

use App\Backup\Backups;
use App\Backup\Contents;
use App\Backup\SiteReset;
use App\Models\Form;
use App\Models\Page;
use App\Models\SettingLog;
use App\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class SiteResetTest extends TestCase
{
    use MakesContent, ManagesSettings;

    private const SCREEN = '/admin/siteyi-sifirla';

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/sifirla-test-'.getmypid().'-'.uniqid();
        File::makeDirectory($this->root.'/medya/a', recursive: true);
        File::makeDirectory($this->root.'/yanit');
        config(['filesystems.disks.twill_media_library.root' => $this->root.'/medya']);
        $this->app->when(Backups::class)->needs('$directory')->give($this->root.'/yedekler');
        $this->app->when(SiteReset::class)->needs('$directories')->give([$this->root.'/medya', $this->root.'/yanit']);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->root));
    }

    public function test_every_table_is_either_reset_or_kept_on_purpose(): void
    {
        $kept = ['twill_users', 'twill_password_resets', 'two_factor_logins', 'setting_logs', 'activity_log', 'consent_records', 'edit_locks', 'migrations'];

        $this->assertEqualsCanonicalizing(Schema::getTableListing(DB::getDatabaseName(), false), [...Contents::TABLES, ...SiteReset::ALSO, ...$kept]);
    }

    public function test_site_is_reset_only_after_three_confirmations(): void
    {
        $this->content();
        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users');
        $last = ['ad' => 'Dolu Kurum', 'parola' => 'dogru-parola-42', 'medya' => 1];
        $admin->forceFill(['password' => bcrypt('dogru-parola-42')])->save();

        // Adım atlanamaz.
        $this->delete(self::SCREEN, $last)->assertSessionHasErrors('adim');
        $this->post(self::SCREEN.'/onay', ['adim' => 2]);
        $this->delete(self::SCREEN, $last)->assertSessionHasErrors('adim');
        $this->assertSame(1, Page::query()->count());

        $this->get(self::SCREEN)->assertOk()->assertSee('Adım 1 / 3')->assertSee('Emin misiniz?');
        $this->post(self::SCREEN.'/onay', ['adim' => 1]);
        $this->get(self::SCREEN)->assertSee('Adım 2 / 3')->assertSee('Gerçekten emin misiniz?');
        $this->post(self::SCREEN.'/onay', ['adim' => 2]);
        $this->get(self::SCREEN)->assertSee('Adım 3 / 3')->assertSee('Son kez soruyoruz: emin misiniz?');

        $this->delete(self::SCREEN, ['ad' => 'Başka'] + $last)->assertSessionHasErrors('ad');
        $this->delete(self::SCREEN, ['parola' => 'yanlis'] + $last)->assertSessionHasErrors('parola')->assertSessionMissing('_old_input.parola');
        $this->assertSame(1, Page::query()->count());

        $this->delete(self::SCREEN, $last)->assertRedirect('/admin/yedekler')->assertSessionHasNoErrors();

        foreach (['pages', 'page_translations', 'articles', 'redirects', 'form_entries', 'setting_secrets', 'api_keys', 'missing_pages'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }

        $this->assertSame(1, Form::query()->count());
        $this->assertSame([], File::allFiles($this->root.'/medya'));
        $this->assertSame([], File::allFiles($this->root.'/yanit'));
        $this->assertNotSame('Dolu Kurum', $this->freshSettings()->live('genel')['name']);
        $this->assertNotNull($admin->fresh());
        $this->assertSame(1, SettingLog::query()->where('action', 'sifirla')->count());
        $this->assertStringNotContainsString('dogru-parola-42', SettingLog::query()->get()->toJson());
        $this->get('/admin')->assertOk();
        $this->get('/hakkinda')->assertNotFound();

        // Onay bir kez geçer.
        $this->delete(self::SCREEN, $last)->assertSessionHasErrors('adim');

        // Kendiliğinden alınan yedek siteyi geri getirir.
        $name = array_key_first(app(Backups::class)->all());
        $this->assertStringEndsWith('-sifirlama', $name);
        $this->get('/admin/yedekler')->assertSee('Site sıfırlanmadan önce');
        $this->post("/admin/yedekler/$name/geri-yukle", ['medya' => 1, 'onay' => 1])->assertSessionHasNoErrors();
        $this->freshSettings();
        $this->get('/hakkinda')->assertOk()->assertSee('Dolu Kurum');
        $this->assertSame('resim', File::get($this->root.'/medya/a/resim.jpg'));
    }

    public function test_nothing_is_deleted_when_the_backup_fails(): void
    {
        $this->content();
        $admin = $this->admin();
        $admin->forceFill(['password' => bcrypt('dogru-parola-42')])->save();
        File::put($this->root.'/yedekler', 'dizin değil');

        $this->actingAs($admin, 'twill_users')->withSession(['sifirlama' => ['adim' => 2, 'an' => now()->getTimestamp()]])
            ->delete(self::SCREEN, ['ad' => 'Dolu Kurum', 'parola' => 'dogru-parola-42', 'medya' => 1])->assertSessionHasErrors('yedek');

        $this->assertSame(1, Page::query()->count());
        $this->assertFileExists($this->root.'/medya/a/resim.jpg');
    }

    public function test_confirmations_expire_and_can_be_cancelled(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->post(self::SCREEN.'/onay', ['adim' => 1]);
        $this->post(self::SCREEN.'/vazgec')->assertRedirect('/admin/yedekler');
        $this->get(self::SCREEN)->assertSee('Adım 1 / 3');

        $this->post(self::SCREEN.'/onay', ['adim' => 1]);
        $this->travel(11)->minutes();
        $this->get(self::SCREEN)->assertSee('Adım 1 / 3');
    }

    public function test_editor_is_refused(): void
    {
        $this->content();
        $this->actingAs($this->editor(), 'twill_users')->withSession(['sifirlama' => ['adim' => 2, 'an' => now()->getTimestamp()]]);

        $this->get(self::SCREEN)->assertForbidden();
        $this->post(self::SCREEN.'/onay', ['adim' => 1])->assertForbidden();
        $this->delete(self::SCREEN, ['ad' => 'Dolu Kurum', 'parola' => 'parola'])->assertForbidden();
        $this->assertSame(1, Page::query()->count());
    }

    private function content(): void
    {
        $this->page('Hakkında', 'hakkinda');
        $this->article('Duyuru', 'duyuru');
        $this->redirectRule('/eski', '/hakkinda');
        $this->publishSettings('genel', ['name' => 'Dolu Kurum']);
        DB::table('missing_pages')->insert(['path' => '/yok', 'hits' => 1, 'first_seen_at' => now(), 'last_seen_at' => now()]);
        DB::table('setting_secrets')->insert(['section' => 'eposta', 'field' => 'password', 'value' => 'x', 'created_at' => now()]);
        File::put($this->root.'/medya/a/resim.jpg', 'resim');
        File::put($this->root.'/yanit/1', 'yanıt');
    }

    private function freshSettings(): Settings
    {
        $this->app->forgetInstance(Settings::class);

        return app(Settings::class);
    }
}
