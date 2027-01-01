<?php

namespace Tests\Feature;

use App\Backup\Archive;
use App\Backup\AutoBackup;
use App\Backup\BackupFailed;
use App\Backup\Backups;
use App\Backup\Contents;
use App\Models\Article;
use App\Models\SettingLog;
use App\Settings\Package;
use App\Settings\Secrets;
use App\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use MakesContent, ManagesSettings;

    private const SCREEN = '/admin/yedekler';

    private string $directory;

    private string $media;

    protected function setUp(): void
    {
        parent::setUp();
        $root = sys_get_temp_dir().'/yedek-test-'.getmypid().'-'.uniqid();
        [$this->directory, $this->media] = [$root.'/yedekler', $root.'/medya'];
        File::makeDirectory($this->media, recursive: true);
        config(['filesystems.disks.twill_media_library.root' => $this->media]);
        $this->app->when(Backups::class)->needs('$directory')->give($this->directory);
        $this->app->when(AutoBackup::class)->needs('$status')->give($this->directory.'/otomatik.json');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
    }

    public function test_every_table_is_either_in_the_backup_or_left_out_on_purpose(): void
    {
        $tables = array_diff(Schema::getTableListing(DB::getDatabaseName(), false), Contents::TABLES, Contents::EXCLUDED);

        $this->assertSame([], array_values($tables), 'Yeni tablo App\Backup\Contents içindeki iki listeden birine yazılmalı.');
        $this->assertSame([], array_values(array_diff([...Contents::TABLES, ...Contents::EXCLUDED], Schema::getTableListing(DB::getDatabaseName(), false))));
    }

    public function test_admin_takes_a_backup_and_restores_content_settings_and_media(): void
    {
        $page = $this->page('Eski başlık', 'yedek-sayfasi');
        $this->publishSettings('genel', ['name' => 'Eski Kurum']);
        $this->draftSettings('genel', ['name' => 'Taslak Kurum']);
        File::makeDirectory($this->media.'/a b');
        File::put($this->media.'/a b/görsel.jpg', 'ilk hâli');
        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users');

        $this->get(self::SCREEN)->assertOk()->assertSee('Henüz yedek yok.');
        $this->post(self::SCREEN, ['medya' => 1])->assertRedirect(self::SCREEN);
        $name = $this->only();
        $this->get(self::SCREEN)->assertOk()->assertSee('Elle alındı')->assertSee('1 sayfa');
        $before = $this->rows();

        // Yedekten sonraki her şey: değişen, eklenen ve silinen kayıt; yeni ayar; silinen ve eklenen dosya; yeni parola.
        $page->update(['published' => false]);
        $page->translateOrNew('tr')->title = 'Yeni başlık';
        $page->save();
        $this->article('Sonradan', 'sonradan');
        $this->publishSettings('genel', ['name' => 'Yeni Kurum']);
        File::delete($this->media.'/a b/görsel.jpg');
        File::put($this->media.'/yeni.pdf', 'yeni belge');
        $secret = Secrets::store('eposta', 'password', 'sonradan-girilen-parola');
        $open = $this->get("/admin/pages/{$page->id}/edit")->assertOk()->getContent();
        preg_match('/acilis=([0-9a-f.-]+)/', $open, $token);

        $confirm = $this->get(self::SCREEN."/$name/geri-yukle")->assertOk()->assertSee('Şimdiki içeriğin ve ayarların değişeceğini anladım.');
        $this->assertStringContainsString('name="medya"', $confirm->getContent());
        $this->post(self::SCREEN."/$name/geri-yukle", ['medya' => 1])->assertSessionHasErrors('onay');
        $this->assertSame('Yeni başlık', $page->fresh()->title);

        $this->post(self::SCREEN."/$name/geri-yukle", ['medya' => 1, 'onay' => 1])->assertRedirect(self::SCREEN)->assertSessionHasNoErrors();
        $this->assertSame($before, $this->rows());
        $this->assertSame('Eski başlık', $page->fresh()->title);
        $this->assertSame(0, Article::query()->count());
        $this->assertSame('ilk hâli', File::get($this->media.'/a b/görsel.jpg'));
        $this->assertFileExists($this->media.'/yeni.pdf');
        $this->assertSame('sonradan-girilen-parola', Secrets::reveal($secret));
        $this->assertNotNull($admin->fresh());
        $this->app->forgetInstance(Settings::class);
        $this->assertSame('Eski Kurum', app(Settings::class)->live('genel')['name']);
        $this->assertSame('Taslak Kurum', app(Settings::class)->draft('genel')['name']);
        $this->get('/yedek-sayfasi')->assertOk()->assertSee('Eski Kurum')->assertDontSee('Yeni Kurum');

        // Geri yüklemeden önce açılmış form eski içeriği sessizce ezemez.
        $this->putJson("/admin/pages/{$page->id}?acilis={$token[1]}", ['title' => ['tr' => 'Açık kalan form']])->assertJsonPath('variant', 'error');
        $this->assertSame('Eski başlık', $page->fresh()->title);

        // Vazgeçme: kendiliğinden alınan yedek yeni hâli geri getirir.
        $undo = collect(app(Backups::class)->all())->keys()->first(fn (string $key) => str_ends_with($key, '-once'));
        $this->post(self::SCREEN."/$undo/geri-yukle", ['onay' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Yeni başlık', $page->fresh()->title);
        $this->assertSame(1, Article::query()->count());

        $this->assertEqualsCanonicalizing(['yedek-al', 'yedek-geri', 'yedek-geri'], SettingLog::query()->where('section', 'yedekleme')->where('action', 'like', 'yedek-%')->pluck('action')->all());
    }

    public function test_backup_holds_no_password_account_or_visitor_record(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users');
        Secrets::store('eposta', 'password', 'cok-gizli-parola');
        $row = DB::table('setting_secrets')->value('value');
        $name = app(Backups::class)->create('elle', true);

        $zip = new ZipArchive;
        $zip->open(app(Backups::class)->path($name));
        $all = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $this->assertDoesNotMatchRegularExpression('/users|secret|api_keys|consent|two_factor|\.env/', $zip->getNameIndex($i));
            $all .= $zip->getFromIndex($i);
        }

        foreach (['cok-gizli-parola', $row, $admin->email, $admin->password, config('app.key')] as $secret) {
            $this->assertStringNotContainsString($secret, $all);
        }

        $this->assertSame('0600', substr(sprintf('%o', fileperms(app(Backups::class)->path($name))), -4));
        $this->assertStringNotContainsString('yedek', json_encode(app(Package::class)->export()['bolumler']['yedekleme'] ?? []));
    }

    public function test_downloaded_file_can_be_uploaded_again_but_a_changed_or_foreign_one_cannot(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->page('Bir', 'bir');
        $name = app(Backups::class)->create('elle', false);
        $path = app(Backups::class)->path($name);

        $download = $this->get(self::SCREEN."/$name/indir")->assertOk()->assertDownload(config('site.key').'-'.$name.'.zip');
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $bytes = File::get($path);
        $this->delete(self::SCREEN."/$name")->assertRedirect(self::SCREEN);
        $this->assertSame([], app(Backups::class)->all());

        $this->upload($bytes)->assertSessionHasNoErrors();
        $this->assertSame(1, array_values(app(Backups::class)->all())[0]->rows('pages'));
        app(Backups::class)->delete($this->only());

        $this->upload('zip değil')->assertSessionHasErrors('yedek');
        $this->upload($this->tampered($bytes, fn (ZipArchive $zip) => $zip->addFromString('veri/pages.jsonl', '{"id":99}'."\n")))->assertSessionHasErrors('yedek');
        $this->upload($this->tampered($bytes, fn (ZipArchive $zip) => $zip->addFromString('yedek.json', str_replace('"elle"', '"once"', $zip->getFromName('yedek.json')))))->assertSessionHasErrors('yedek');

        $key = config('app.key');
        config(['app.key' => 'base64:baska-kurulum']);
        $this->upload($bytes)->assertSessionHasErrors('yedek');
        config(['app.key' => $key, 'site.key' => 'baska-site']);
        $this->upload($bytes)->assertSessionHasErrors('yedek');
        $this->assertSame([], app(Backups::class)->all());
    }

    public function test_failed_restore_leaves_the_site_as_it_was(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $page = $this->page('Yedekteki', 'yedekteki');
        $name = app(Backups::class)->create('elle', false);
        $page->translateOrNew('tr')->title = 'Şimdiki';
        $page->save();
        $before = $this->rows();

        // İmzası doğru ama satırı bu veritabanına uymayan dosya: son tablolardan birinde hata verir.
        $path = app(Backups::class)->path($name);
        File::put($path, $this->tampered(File::get($path), function (ZipArchive $zip) {
            $line = '{"id":1,"olmayan_sutun":1}'."\n";
            $summary = json_decode($zip->getFromName('yedek.json'), true);
            $summary['tablolar']['menus'] = ['satir' => 1, 'ozet' => hash('sha256', $line)];
            $zip->addFromString('veri/menus.jsonl', $line);
            $zip->addFromString('yedek.json', $json = json_encode($summary));
            $zip->addFromString('imza.txt', Archive::sign($json));
        }));

        $this->post(self::SCREEN."/$name/geri-yukle", ['onay' => 1])->assertSessionHasErrors('yedek');
        $this->assertSame($before, $this->rows());
        $this->assertSame(1, (int) DB::selectOne('select @@foreign_key_checks as acik')->acik);

        // Tabloları farklı bir sürümün yedeği hiç denenmez.
        File::put($path, $this->tampered(File::get($path), function (ZipArchive $zip) {
            $summary = json_decode($zip->getFromName('yedek.json'), true);
            $summary['yapi'][] = '2099_01_01_000000_gelecek';
            $zip->addFromString('yedek.json', $json = json_encode($summary));
            $zip->addFromString('imza.txt', Archive::sign($json));
        }));
        $this->get(self::SCREEN."/$name/geri-yukle")->assertOk()->assertSee('veritabanı yapısı farklı')->assertDontSee('name="onay"', false);
        $this->post(self::SCREEN."/$name/geri-yukle", ['onay' => 1])->assertSessionHasErrors('yedek');
        $this->assertSame($before, $this->rows());
    }

    public function test_two_operations_cannot_run_together(): void
    {
        File::makeDirectory($this->directory);
        $lock = fopen($this->directory.'/.kilit', 'c');
        flock($lock, LOCK_EX);

        $this->expectException(BackupFailed::class);
        $this->expectExceptionMessage('Başka bir yedek işlemi sürüyor');
        app(Backups::class)->create('elle', false);
    }

    #[DataProvider('requests')]
    public function test_editor_and_guest_are_refused(string $method, string $path): void
    {
        $name = app(Backups::class)->create('elle', false);
        $path = str_replace('{name}', $name, self::SCREEN.$path);

        $this->call($method, $path, ['onay' => 1])->assertRedirect('/admin/login');
        $this->actingAs($this->editor(), 'twill_users');
        $this->call($method, $path, ['onay' => 1])->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('/admin/yedekler');
        $this->assertCount(1, app(Backups::class)->all());
    }

    public static function requests(): array
    {
        return [['GET', ''], ['POST', ''], ['POST', '/yukle'], ['GET', '/{name}/indir'], ['GET', '/{name}/geri-yukle'], ['POST', '/{name}/geri-yukle'], ['DELETE', '/{name}']];
    }

    public function test_only_backup_names_reach_the_disk(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        foreach (['yok', '..%2F..%2F.env', '.kilit', 'otomatik.json'] as $name) {
            $this->get(self::SCREEN."/$name/indir")->assertNotFound();
        }

        foreach (['../a.jpg', 'a/../../b.jpg', '/etc/passwd', '.htaccess', 'a/.gizli', 'kabuk.php', 'kabuk.PHP8', 'a\\b.jpg', "a\0.jpg", ''] as $path) {
            $this->assertFalse(Contents::safe($path), $path);
        }
    }

    public function test_automatic_backup_is_off_until_published_and_keeps_only_the_chosen_number(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->get('/admin/ayarlar/yedekleme')->assertOk()->assertSee('Ne sıklıkla')
            ->assertSeeInOrder(['Nereye alınır?', 'storage/app/private/yedekler', 'Son otomatik yedek', 'Henüz alınmadı.', 'Otomatik yedek kapalı.', 'Yedekleri aç']);
        $this->get('/admin')->assertOk();
        $this->assertSame([], app(Backups::class)->all());

        $this->save('yedekleme', ['auto' => 'gunluk', 'media' => false, 'keep' => 2])->assertOk();
        $this->get('/admin')->assertOk();
        $this->assertSame([], app(Backups::class)->all());

        $this->publish('yedekleme')->assertRedirect();
        $this->get('/admin')->assertOk();
        $this->get('/admin')->assertOk();
        $this->assertCount(1, app(Backups::class)->all());
        $manual = app(Backups::class)->create('elle', false);

        for ($i = 0; $i < 3; $i++) {
            foreach (File::glob($this->directory.'/*') as $file) {
                touch($file, filemtime($file) - 90000);
            }
            File::delete($this->directory.'/otomatik.json');
            $this->get('/admin')->assertOk();
        }

        $names = array_keys(app(Backups::class)->all());
        $this->assertCount(2, array_filter($names, fn (string $name) => str_ends_with($name, '-otomatik')));
        $this->assertContains($manual, $names);

        $this->publishSettings('yedekleme', ['auto' => 'kapali']);
        $this->assertSame(2, app(Settings::class)->live('yedekleme')['keep']);
    }

    public function test_failed_automatic_backup_is_shown_and_not_retried_on_every_request(): void
    {
        $this->publishSettings('yedekleme', ['auto' => 'gunluk', 'media' => false]);
        File::makeDirectory($this->directory);
        $lock = fopen($this->directory.'/.kilit', 'c');
        flock($lock, LOCK_EX);
        $this->actingAs($this->admin(), 'twill_users');

        $this->get('/admin')->assertOk();
        flock($lock, LOCK_UN);
        $this->get(self::SCREEN)->assertOk()->assertSee('Son otomatik yedek alınamadı:')->assertSee('Başka bir yedek işlemi sürüyor');
        $this->assertSame([], app(Backups::class)->all());
    }

    private function only(): string
    {
        $names = array_keys(app(Backups::class)->all());
        $this->assertCount(1, $names);

        return $names[0];
    }

    /** Yedeğe giren bütün tabloların içeriği. */
    private function rows(): array
    {
        return array_map(fn (string $table) => json_decode(json_encode(DB::table($table)->get()->sortBy(fn (object $row) => json_encode($row))->values()), true), array_combine(Contents::TABLES, Contents::TABLES));
    }

    private function upload(string $bytes)
    {
        return $this->from(self::SCREEN)->post(self::SCREEN.'/yukle', ['yedek' => UploadedFile::fake()->createWithContent('yedek.zip', $bytes)]);
    }

    private function tampered(string $bytes, callable $change): string
    {
        $file = $this->directory.'/degisen.tmp';
        File::put($file, $bytes);
        $zip = new ZipArchive;
        $zip->open($file);
        $change($zip);
        $zip->close();
        $bytes = File::get($file);
        File::delete($file);

        return $bytes;
    }
}
