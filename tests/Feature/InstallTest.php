<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use App\Site\DemoContent;
use App\Site\Site;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use MakesContent;

    /** @return array<string, array{string}> depodaki bütün siteler */
    public static function sites(): array
    {
        $keys = array_map('basename', glob(__DIR__.'/../../resources/sites/*', GLOB_ONLYDIR));

        return array_combine($keys, array_map(fn (string $key) => [$key], $keys));
    }

    private function rowCounts(): array
    {
        return collect(Schema::getTableListing(schemaQualified: false))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }

    #[DataProvider('sites')]
    public function test_demo_loads_into_an_empty_database_and_never_duplicates(string $key): void
    {
        $directory = resource_path("sites/$key/demo");
        $load = fn () => app(DemoContent::class)->load(require "$directory/content.php", "$directory/images");

        $this->assertGreaterThan(0, array_sum($load()));
        $counts = $this->rowCounts();
        $this->get('/')->assertOk();

        $this->assertSame(0, array_sum($load()));
        $this->assertSame($counts, $this->rowCounts());
    }

    #[DataProvider('sites')]
    public function test_site_definition_is_valid_and_shared_code_does_not_know_it(string $key): void
    {
        $this->assertTrue((new Site($key, resource_path('sites')))->isValid());
        $this->assertFileExists(resource_path("sites/$key/theme.css"));

        $shared = [];

        foreach (['app', 'config', 'database', 'lang', 'routes', 'resources/views', 'resources/css'] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($directory), \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (str_contains((string) file_get_contents($file), $key)) {
                    $shared[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $shared, 'Ortak kodda site anahtarı geçmemeli.');
    }

    public function test_invalid_site_stops_the_deploy_check_and_every_request(): void
    {
        $this->app->instance(Site::class, new Site('yok', resource_path('sites')));

        $this->artisan('site:check')->assertFailed();
        $this->get('/')->assertStatus(503)->assertDontSee('yok');
        $this->get('/admin/login')->assertStatus(503);
    }

    public function test_admin_is_created_without_echoing_the_password(): void
    {
        $password = 'cok-uzun-parola-1';

        $this->artisan('site:admin')
            ->expectsQuestion('Ad soyad', 'Deneme')
            ->expectsQuestion('E-posta', 'Yeni@Example.test')
            ->expectsQuestion('Parola (en az 12 karakter, harf ve rakam)', $password)
            ->expectsQuestion('Parola (tekrar)', $password)
            ->doesntExpectOutputToContain($password)
            ->assertSuccessful();

        $user = User::query()->sole();
        $this->assertSame(['yeni@example.test', 'SUPERADMIN'], [$user->email, $user->role]);
        $this->assertTrue(password_verify($password, $user->password));
    }

    public function test_short_admin_password_is_rejected(): void
    {
        $this->artisan('site:admin')
            ->expectsQuestion('Ad soyad', 'Deneme')
            ->expectsQuestion('E-posta', 'yeni@example.test')
            ->expectsQuestion('Parola (en az 12 karakter, harf ve rakam)', 'kisa1')
            ->expectsQuestion('Parola (tekrar)', 'kisa1')
            ->assertFailed();

        $this->assertDatabaseCount('twill_users', 0);
    }
}
