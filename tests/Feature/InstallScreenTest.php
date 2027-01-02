<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use App\Install\EnvFile;
use App\Install\Installation;
use App\Install\Requirements;
use App\Settings\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class InstallScreenTest extends TestCase
{
    /** @var array<string, string> her koşuda yeni parolalar üretilir */
    private array $form;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $password = Str::password(20, symbols: false).'a1';
        $this->form = [
            'site_name' => 'Deneme Derneği',
            'name' => 'Deneme Yönetici',
            'email' => 'Kurucu@Example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'database_password' => Str::random(24),
        ];

        $this->directory = storage_path('framework/testing/kurulum');
        File::ensureDirectoryExists($this->directory);
        File::cleanDirectory($this->directory);
        File::put($this->directory.'/.env', "SITE_KEY=deneme\nAPP_KEY=\nAPP_URL=http://localhost\nDB_PASSWORD=\"a b\"\n");
        $this->app->useEnvironmentPath($this->directory)->loadEnvironmentFrom('.env');
        $this->app->instance(Installation::class, new Installation($this->directory.'/isaret.json'));

        File::ensureDirectoryExists(public_path('build'));
        Schema::dropAllTables();
        RefreshDatabaseState::$migrated = false;

        // Bağlantı kurulduktan sonra değişir; yalnızca sahiplik denetiminde okunur.
        DB::connection()->getPdo();
        config(['database.connections.mysql.password' => $this->form['database_password'], 'site.contact.recipient' => null]);
        $this->partialMock(Requirements::class)->shouldReceive('problems')->andReturn([])->byDefault();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_every_address_leads_to_the_form_until_the_site_is_installed(): void
    {
        $this->get('/')->assertRedirect('/kurulum');
        $this->get('/admin/login')->assertRedirect('/kurulum');
        $this->postJson('/tercih')->assertStatus(503);
        $this->get('/kurulum')->assertOk()->assertSee('Siteyi kurun')->assertSee('DB_PASSWORD')->assertDontSee($this->form['database_password'])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame([], Schema::getTableListing(DB::getDatabaseName()));
    }

    /** İlk istek kök adrese gelir; APP_KEY henüz yokken şifreli oturum açılamaz. */
    public function test_first_visit_works_before_the_application_key_exists(): void
    {
        config(['app.key' => '', 'session.driver' => 'file', 'session.encrypt' => true]);
        array_map($this->app->forgetInstance(...), ['encrypter', 'session', 'session.store', 'redirect', StartSession::class]);

        $this->get('/')->assertRedirect('/kurulum')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/kurulum')->assertOk()->assertSee('Siteyi kurun');
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:.{44}$/m', File::get($this->directory.'/.env'));
    }

    /** SSH'sız kurulumda artisan, web kökünü uygulamanın yanında bulur. */
    public function test_console_finds_the_web_root_of_the_flat_layout(): void
    {
        File::ensureDirectoryExists($this->directory.'/uygulama/bootstrap');
        File::copy(base_path('bootstrap/app.php'), $this->directory.'/uygulama/bootstrap/app.php');

        try {
            foreach (['ozel-kok', 'httpdocs', 'public_html'] as $root) {
                File::ensureDirectoryExists($this->directory."/$root/build");
                File::put($this->directory."/$root/build/site.json", '{}');
                $this->assertSame($this->directory."/$root", (require $this->directory.'/uygulama/bootstrap/app.php')->publicPath());
            }

            File::ensureDirectoryExists($this->directory.'/uygulama/public');
            $this->assertSame($this->directory.'/uygulama/public', (require $this->directory.'/uygulama/bootstrap/app.php')->publicPath());
        } finally {
            Application::setInstance($this->app);
        }
    }

    public function test_installer_speaks_english_and_hands_its_language_to_the_panel(): void
    {
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')->get('/kurulum')->assertOk()->assertSee('Set up the site')->assertSee('<html lang="en"', false)
            ->assertSee('Database password')->assertDontSee('Siteyi kurun');
        $this->withHeader('Accept-Language', 'de')->get('/kurulum')->assertSee('Siteyi kurun');
        $this->withHeader('Accept-Language', 'tr')->get('/kurulum?dil=en')->assertSee('Set up the site')->assertSee('name="dil" value="en"', false);

        $this->post('/kurulum', ['dil' => 'en', 'database_password' => 'x'] + $this->form)->assertSee('does not match DB_PASSWORD');
        $this->post('/kurulum', ['dil' => 'en'] + $this->form)->assertOk()->assertSee('Installation complete');
        $this->assertSame('en', User::query()->sole()->language);
        $this->assertSame('en', app(Settings::class)->get('genel.panel_language'));
        $this->get('/')->assertSee('<html lang="tr"', false);
    }

    public function test_form_creates_tables_settings_and_the_admin_then_disappears(): void
    {
        $this->post('/kurulum', $this->form)->assertOk()->assertSee('Kurulum tamamlandı')->assertDontSee($this->form['password']);

        $user = User::query()->sole();
        $this->assertSame(['kurucu@example.test', 'SUPERADMIN'], [$user->email, $user->role]);
        $this->assertTrue(password_verify($this->form['password'], $user->password));
        $this->assertSame('Deneme Derneği', app(Settings::class)->get('genel.name'));
        $this->assertStringContainsString('kurucu@example.test', DB::table('forms')->get()->toJson());

        $this->get('/kurulum')->assertNotFound();
        $this->get('/admin/login')->assertOk();
        $this->post('/kurulum', ['email' => 'ikinci@example.test'] + $this->form);
        $this->assertSame(1, User::query()->count());
    }

    /** Web isteğinde konsol hoşgörüsü yoktur; bazı migration'lar ayarları okur. */
    public function test_settings_fall_back_to_defaults_only_while_tables_are_being_created(): void
    {
        (fn () => $this->isRunningInConsole = false)->call($this->app);
        app(Installation::class)->running = true;
        $this->assertSame(['tr'], array_slice(app(Settings::class)->get('genel.languages'), 0, 1));

        app(Installation::class)->running = false;
        app(Settings::class)->reload();
        $this->expectException(QueryException::class);
        app(Settings::class)->get('genel.languages');
    }

    public function test_expired_session_returns_to_the_form(): void
    {
        (fn () => $this->isRunningInConsole = false)->call($this->app);

        $this->post('/kurulum', $this->form)->assertRedirect('/kurulum');
    }

    public function test_wrong_database_password_installs_nothing_and_is_limited(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post('/kurulum', ['database_password' => $wrong = Str::random(24)] + $this->form)->assertStatus(422)
                ->assertSee('aynı değil')->assertDontSee($wrong)->assertDontSee($this->form['password']);
        }

        $this->post('/kurulum', $this->form)->assertStatus(422)->assertSee('Çok fazla yanlış deneme');
        $this->assertSame([], Schema::getTableListing(DB::getDatabaseName()));
    }

    public function test_invalid_fields_are_listed_and_kept(): void
    {
        $this->post('/kurulum', ['password' => Str::random(5), 'site_name' => ''] + $this->form)->assertStatus(422)
            ->assertSee('href="#password"', false)->assertSee('href="#site_name"', false)->assertSee('value="Deneme Yönetici"', false);
        $this->assertSame([], Schema::getTableListing(DB::getDatabaseName()));
    }

    public function test_another_applications_database_is_refused(): void
    {
        Schema::create('wp_posts', fn ($table) => $table->id());
        $this->assertTrue(app(Installation::class)->databaseIsForeign());

        Schema::create('migrations', function ($table) {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
        DB::table('migrations')->insert(['migration' => '2020_01_01_000000_baska', 'batch' => 1]);
        $this->assertTrue(app(Installation::class)->databaseIsForeign());
    }

    public function test_new_version_with_pending_migrations_waits_for_the_owner(): void
    {
        $this->post('/kurulum', $this->form)->assertOk();
        File::put($this->directory.'/isaret.json', '{"version":"v0.0.1"}');
        $last = DB::table('migrations')->where('migration', 'like', '%setting%')->orderByDesc('id')->first() ?? DB::table('migrations')->orderByDesc('id')->first();

        // Bekleyen migration yoksa sürüm sessizce işaretlenir.
        $this->get('/admin/login')->assertOk();

        File::put($this->directory.'/isaret.json', '{"version":"v0.0.1"}');
        DB::table('migrations')->where('id', $last->id)->delete();
        $this->get('/kurulum')->assertOk()->assertSee('Sürümü tamamlayın')->assertDontSee('name="email"', false);
        $this->post('/kurulum', ['database_password' => Str::random(24)])->assertStatus(422);
    }

    public function test_new_migrations_under_the_same_version_name_are_noticed(): void
    {
        $this->post('/kurulum', $this->form)->assertOk();
        $marker = $this->directory.'/isaret.json';
        $state = json_decode(File::get($marker), true);
        $this->assertGreaterThan(5, $state['migrations']);

        File::put($marker, json_encode(['migrations' => $state['migrations'] - 1] + $state));
        DB::table('migrations')->where('id', DB::table('migrations')->max('id'))->delete();
        $this->get('/kurulum')->assertOk()->assertSee('Sürümü tamamlayın');
    }

    public function test_database_outage_never_reopens_the_installer(): void
    {
        File::put($this->directory.'/isaret.json', '{"version":"v0.0.1"}');
        Schema::shouldReceive('hasTable')->andThrow(new \RuntimeException('bağlantı yok'));

        $this->assertTrue(app(Installation::class)->ready());
    }

    public function test_generated_values_are_written_without_touching_other_lines(): void
    {
        $this->assertTrue(EnvFile::write(['APP_KEY' => 'base64:abc+/=']));
        $this->assertFalse(EnvFile::write(['APP_URL' => "https://ornek.test\nDB_HOST=kotu"]));
        $this->assertSame("SITE_KEY=deneme\nAPP_KEY=base64:abc+/=\nAPP_URL=http://localhost\nDB_PASSWORD=\"a b\"\n", File::get($this->directory.'/.env'));
    }
}
