<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use App\Models\Menu;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Repositories\PageRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use MakesContent;

    private function payload(array $fields): array
    {
        return array_replace([
            'title' => ['tr' => 'Deneme'],
            'slug' => ['tr' => 'deneme'],
            'template' => 'standard',
            'published' => true,
            'languages' => [['value' => 'tr', 'published' => true], ['value' => 'en', 'published' => false]],
        ], $fields);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/pages')->assertRedirect('/admin/login');
        $this->putJson('/admin/pages/1', [])->assertUnauthorized();
    }

    public function test_block_order_is_kept_in_draft_preview_and_public_page(): void
    {
        $page = $this->page('Deneme', 'deneme', ['published' => false]);
        $first = $this->textBlock(1, 'Birinci blok');
        $second = $this->textBlock(2, 'İkinci blok');
        $third = $this->block(3, 'calltoaction', ['title' => ['tr' => 'Üçüncü blok']]);
        $this->actingAs($this->editor(), 'twill_users');

        $this->putJson("/admin/pages/$page->id", $this->payload(['published' => false, 'blocks' => [$first, $second, $third]]))->assertOk();
        $this->get('/deneme')->assertNotFound();

        $reordered = $this->payload(['blocks' => [$third, $first, $second]]);
        $order = ['Üçüncü blok', 'Birinci blok', 'İkinci blok'];

        $this->putJson("/admin/pages/preview/$page->id", $reordered)->assertOk()->assertSeeInOrder($order);
        $this->assertFalse((bool) $page->refresh()->published);

        $this->putJson("/admin/pages/$page->id", $reordered)->assertOk();
        $this->get('/deneme')->assertOk()->assertSeeInOrder($order);

        $this->putJson("/admin/pages/$page->id", $this->payload(['blocks' => [$second]]))->assertOk();
        $this->get('/deneme')->assertSee('İkinci blok')->assertDontSee('Birinci blok')->assertDontSee('Üçüncü blok');
    }

    public function test_only_the_six_site_blocks_are_available(): void
    {
        $page = $this->page('Deneme', 'deneme');
        $html = $this->actingAs($this->editor(), 'twill_users')->get("/admin/pages/$page->id/edit")->assertOk()->getContent();

        preg_match_all('/a17-block-app-([a-z]+)/', $html, $matches);

        $this->assertEqualsCanonicalizing(
            ['calltoaction', 'hero', 'latestnews', 'richtext', 'servicecards', 'textimage'],
            array_values(array_unique($matches[1])),
        );
    }

    public function test_unsafe_block_link_and_reserved_address_are_rejected(): void
    {
        $page = $this->page('Deneme', 'deneme');
        $this->actingAs($this->editor(), 'twill_users');

        $block = $this->block(7, 'calltoaction', ['title' => ['tr' => 'X'], 'link_url' => 'javascript:alert(1)']);
        $this->putJson("/admin/pages/$page->id", $this->payload(['blocks' => [$block]]))->assertUnprocessable();
        $this->putJson("/admin/pages/$page->id", $this->payload(['slug' => ['tr' => 'admin']]))->assertUnprocessable();
        $this->putJson("/admin/pages/$page->id", $this->payload(['slug' => ['tr' => 'en']]))->assertUnprocessable();
    }

    public function test_second_home_page_is_rejected(): void
    {
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $page = $this->page('Deneme', 'deneme');

        $this->actingAs($this->editor(), 'twill_users')
            ->putJson("/admin/pages/$page->id", $this->payload(['template' => 'home']))
            ->assertUnprocessable();
    }

    public function test_editor_can_upload_images_but_not_svg(): void
    {
        $this->actingAs($this->editor(), 'twill_users');
        $upload = fn (UploadedFile $file) => $this->post('/admin/media-library/medias', [
            'qqfilename' => $file->getClientOriginalName(),
            'qqfile' => $file,
            'unique_folder_name' => 'deneme',
            'width' => 40,
            'height' => 30,
        ], ['Accept' => 'application/json']);

        $upload(UploadedFile::fake()->image('foto.jpg', 40, 30))->assertOk();
        $this->assertDatabaseHas('twill_medias', ['filename' => 'foto.jpg']);

        $jpeg = UploadedFile::fake()->image('x.jpg', 40, 30)->getContent();

        foreach ([
            'logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>',
            'kabuk.php' => $jpeg,
            'kabuk.php.jpg' => $jpeg,
            'sahte.jpg' => '<?php echo 1;',
        ] as $name => $content) {
            // Sahte yükleme türü adından tahmin eder; içerik denetimi için gerçek dosya gerekir.
            $path = tempnam(sys_get_temp_dir(), 'upload');
            file_put_contents($path, $content);
            $upload(new UploadedFile($path, $name, test: true))->assertUnprocessable();
            unlink($path);
        }

        $this->assertDatabaseCount('twill_medias', 1);
        $this->assertCount(1, Storage::disk('twill_media_library')->allFiles());
    }

    public function test_menu_follows_page_records(): void
    {
        $about = $this->page('Hakkımızda', 'hakkimizda');
        $draft = $this->page('Taslak', 'taslak', ['published' => false]);
        $menu = Menu::query()->where('key', 'header')->firstOrFail();
        $item = fn (int $id, array $fields) => $fields + ['id' => $id, 'label' => [], 'url' => null, 'browsers' => []];
        $link = fn (int $page) => ['browsers' => ['page' => [['id' => $page, 'endpointType' => 'pages']]]];
        $this->actingAs($this->editor(), 'twill_users');
        $save = fn (array $items) => $this->putJson("/admin/menus/$menu->id", ['title' => $menu->title, 'repeaters' => ['items' => $items]]);

        $save([
            $item(1, ['label' => ['tr' => 'Dış site'], 'url' => 'https://example.com/']),
            $item(2, $link($about->id)),
            $item(3, $link($draft->id)),
        ])->assertOk();

        app(PageRepository::class)->update($about->id, $this->payload(['title' => ['tr' => 'Biz kimiz'], 'slug' => ['tr' => 'biz-kimiz']]));

        $this->get('/biz-kimiz')->assertSeeInOrder(['https://example.com/', 'href="/biz-kimiz"'], false)
            ->assertSee('Biz kimiz')->assertDontSee('/taslak');

        $save([$item(1, ['label' => ['tr' => 'X'], 'url' => 'javascript:alert(1)'])])->assertUnprocessable();
        $save([$item(1, [])])->assertUnprocessable();
        $save([])->assertOk();
        $this->assertSame([], $menu->refresh()->items);
    }

    public static function forbiddenForEditor(): array
    {
        return [
            ['get', '/admin/users'],
            ['post', '/admin/users'],
            ['get', '/admin/users/{admin}/edit'],
            ['put', '/admin/users/{admin}'],
            ['delete', '/admin/users/{admin}'],
            ['put', '/admin/users/publish'],
            ['get', '/admin/siteSetting'],
            ['put', '/admin/siteSettings/{setting}'],
            ['get', '/admin/redirects'],
            ['post', '/admin/redirects'],
            ['put', '/admin/redirects/{redirect}'],
            ['delete', '/admin/redirects/{redirect}'],
            ['put', '/admin/redirects/publish'],
        ];
    }

    #[DataProvider('forbiddenForEditor')]
    public function test_editor_is_refused_by_the_server(string $method, string $url): void
    {
        $url = strtr($url, [
            '{admin}' => $this->admin()->id,
            '{setting}' => SiteSetting::query()->value('id'),
            '{redirect}' => $this->redirectRule('/a', '/b')->id,
        ]);
        $data = ['name' => 'x', 'email' => 'x@example.test', 'role' => 'SUPERADMIN', 'from_path' => '/x', 'to_path' => '/y', 'id' => 1];

        $this->actingAs($this->editor(), 'twill_users')->json($method, $url, $data)->assertForbidden();

        $this->assertDatabaseCount('twill_users', 2);
        $this->assertSame('/b', Redirect::query()->sole()->to_path);
    }

    public function test_editor_cannot_raise_own_role(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor, 'twill_users')->putJson("/admin/users/$editor->id", [
            'name' => 'Yeni ad', 'email' => $editor->email, 'role' => 'SUPERADMIN', 'published' => true,
        ]);

        $this->assertSame('PUBLISHER', User::query()->findOrFail($editor->id)->role);
    }

    public function test_menus_cannot_be_added_or_deleted_and_wrong_methods_get_405(): void
    {
        $id = Menu::query()->value('id');
        $this->actingAs($this->admin(), 'twill_users');

        $this->postJson('/admin/menus', ['title' => 'x'])->assertMethodNotAllowed();
        $this->deleteJson("/admin/menus/$id")->assertMethodNotAllowed();
    }

    public function test_admin_can_open_every_section(): void
    {
        $this->redirectRule('/a', '/b');
        $this->actingAs($this->admin(), 'twill_users');

        foreach (['', '/pages', '/articles', '/menus', '/redirects', '/siteSetting', '/users'] as $path) {
            $this->get("/admin$path")->assertOk()->assertDontSee('twill::lang');
        }
    }
}
