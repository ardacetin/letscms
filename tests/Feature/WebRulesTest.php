<?php

namespace Tests\Feature;

use App\Forms\Upload;
use App\Install\WebRules;
use App\Models\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesContent;
use Tests\TestCase;

/** cPanel ve Plesk'in web köküne yazdıkları ile uygulamanın kuralları birbirini bozmaz. */
class WebRulesTest extends TestCase
{
    use MakesContent;

    private const string PANEL = "RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]\n\n# php -- BEGIN cPanel-generated handler, do not edit\nAddHandler application/x-httpd-ea-php84 .php\n# php -- END cPanel-generated handler, do not edit";

    private function rules(): string
    {
        return (string) file_get_contents(base_path('public/.htaccess'));
    }

    /** @return array<string, array{string}> */
    public static function existing(): array
    {
        $unmarked = "<IfModule mod_rewrite.c>\n    <IfModule mod_negotiation.c>\n        Options -MultiViews -Indexes\n    </IfModule>\n    RewriteEngine On\n    RewriteRule ^ index.php [L]\n</IfModule>\n\n<IfModule mod_deflate.c>\n    AddOutputFilterByType DEFLATE text/html\n</IfModule>";

        return [
            'yalnız hosting satırları' => [self::PANEL."\n"],
            'Windows satır sonu' => [str_replace("\n", "\r\n", self::PANEL."\n\n# BEGIN Uygulama: eski\nRewriteRule eski\n# END Uygulama\n")],
            'eski sürümün bölümü' => ["# BEGIN Uygulama: eski\nRewriteRule eski\n# END Uygulama\n\n".self::PANEL],
            'işaretsiz eski kurallar' => [$unmarked."\n\n".self::PANEL],
        ];
    }

    #[Test]
    #[DataProvider('existing')]
    public function hosting_lines_survive_and_our_block_is_renewed_once(string $current): void
    {
        $merged = WebRules::merge($current, $this->rules());

        $this->assertStringContainsString(self::PANEL, $merged);
        $this->assertStringContainsString(trim($this->rules()), $merged);
        $this->assertStringNotContainsString('eski', str_replace(trim($this->rules()), '', $merged));
        $this->assertSame(1, substr_count($merged, 'index.php [L]'));
        $this->assertSame($merged, WebRules::merge($merged, $this->rules()));
    }

    #[Test]
    public function an_empty_root_gets_only_our_rules_and_no_leftover_file(): void
    {
        $directory = sys_get_temp_dir().'/kok-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($directory);

        try {
            $this->assertTrue(WebRules::write("$directory/.htaccess", $this->rules()));
            $this->assertSame($this->rules(), file_get_contents("$directory/.htaccess"));
            $this->assertSame(['.', '..', '.htaccess'], scandir($directory));
            $this->assertFalse(WebRules::write("$directory/yok/.htaccess", $this->rules()));

            file_put_contents("$directory/onceki", self::PANEL);
            $this->app->usePublicPath($directory);
            $this->artisan('site:web-rules', ['previous' => "$directory/onceki"])->assertSuccessful();
            $this->assertStringContainsString(self::PANEL, (string) file_get_contents("$directory/.htaccess"));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    #[Test]
    public function the_panel_saves_and_deletes_with_post_when_put_is_blocked(): void
    {
        $page = $this->page('Hizmet', 'hizmet');
        $this->actingAs($this->admin(), 'twill_users');
        $form = ['title' => ['tr' => 'Yeni ad'], 'slug' => ['tr' => 'hizmet'], 'template' => 'standard', 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => []];

        $this->postJson("/admin/pages/$page->id?_method=PUT", $form)->assertOk();
        $this->assertSame('Yeni ad', $page->refresh()->title);
        $this->assertFalse(DB::table('page_revisions')->where('payload', 'like', '%_method%')->exists());

        $this->postJson("/admin/pages/$page->id?_method=DELETE")->assertOk();
        $this->assertNull(Page::query()->find($page->id));
        $this->get('/admin')->assertOk()->assertSee('name="panel-blocked"', false);
    }

    #[Test]
    public function upload_limit_follows_the_server(): void
    {
        $this->assertSame(min(16, Upload::server()), config('twill.media_library.filesize_limit'));

        $response = $this->actingAs($this->admin(), 'twill_users')->get('/admin')->assertOk();
        Upload::server() < 16 ? $response->assertSee('upload_max_filesize') : $response->assertDontSee('upload_max_filesize');
    }
}
