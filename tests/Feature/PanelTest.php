<?php

namespace Tests\Feature;

use A17\Twill\Models\Media;
use A17\Twill\Models\User;
use A17\Twill\Services\MediaLibrary\ImageService;
use App\Design\DesignRegistry;
use App\Design\Family;
use App\Models\Page;
use App\Models\Redirect;
use App\Repositories\PageRepository;
use App\Settings\Publisher;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Support\MenuBuilder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use ChoosesDesigns, MakesContent;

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

    public function test_only_the_site_blocks_are_available(): void
    {
        $page = $this->page('Deneme', 'deneme');
        $html = $this->actingAs($this->editor(), 'twill_users')->get("/admin/pages/$page->id/edit")->assertOk()->getContent();

        preg_match_all('/a17-block-app-([a-z]+)/', $html, $matches);

        $this->assertEqualsCanonicalizing(
            ['accordion', 'buttons', 'calltoaction', 'columns', 'documents', 'entries', 'form', 'gallery', 'hero', 'latestnews', 'newsletter', 'picture', 'quote', 'richtext', 'servicecards', 'table', 'textimage'],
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

    public function test_editor_can_upload_images_and_svg_is_cleaned(): void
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
            'bos.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>',
            'bozuk.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><rect>',
            'foto.svg' => $jpeg,
            'cizim.jpg' => $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 50" onload="alert(1)"><script>alert(1)</script><rect width="9" height="9"/></svg>',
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

        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $svg);
        $upload(new UploadedFile($path, 'Logo.SVG', test: true))->assertOk();
        unlink($path);
        $logo = Media::query()->where('filename', 'Logo.svg')->sole();
        $this->assertSame([200, 50], [(int) $logo->width, (int) $logo->height]);
        $stored = Storage::disk('twill_media_library')->get($logo->uuid);
        $this->assertStringContainsString('<rect', $stored);
        $this->assertStringNotContainsString('alert', $stored);
        $this->assertStringEndsWith('.svg', ImageService::getUrl($logo->uuid, ['w' => 200]));

        $upload(UploadedFile::fake()->image('foto.webp', 40, 30))->assertOk();
    }

    public function test_menu_follows_page_records(): void
    {
        $about = $this->page('Hakkımızda', 'hakkimizda');
        $draft = $this->page('Taslak', 'taslak', ['published' => false]);
        $item = fn (int $id, array $fields) => $fields + ['id' => $id, 'label' => [], 'url' => null, 'page' => null];
        $this->actingAs($this->admin(), 'twill_users');
        $save = fn (array $items) => $this->putJson('/admin/ayarlar/menuler', ['repeaters' => ['header' => $items]]);

        $save([
            $item(1, ['label' => ['tr' => 'Dış site'], 'url' => 'https://example.com/']),
            $item(2, ['page' => (string) $about->id]),
            $item(3, ['page' => (string) $draft->id]),
        ])->assertOk();
        $this->get('/hakkimizda')->assertDontSee('https://example.com/');
        $this->post('/admin/ayarlar/menuler/yayin')->assertSessionHasNoErrors();

        app(PageRepository::class)->update($about->id, $this->payload(['title' => ['tr' => 'Biz kimiz'], 'slug' => ['tr' => 'biz-kimiz']]));

        $this->get('/biz-kimiz')->assertSeeInOrder(['https://example.com/', 'href="/biz-kimiz"'], false)
            ->assertSee('Biz kimiz')->assertDontSee('/taslak');

        $save([$item(1, ['label' => ['tr' => 'X'], 'url' => 'javascript:alert(1)'])])->assertUnprocessable();
        $save([$item(1, [])])->assertUnprocessable();
        $save([])->assertOk();
        $this->post('/admin/ayarlar/menuler/yayin')->assertSessionHasNoErrors();
        $this->get('/biz-kimiz')->assertDontSee('https://example.com/');
    }

    public function test_menu_opens_three_levels_and_headings_need_no_page(): void
    {
        [$what, $camp, $year, $hidden] = [$this->page('Programlar', 'programlar'), $this->page('Kamp', 'kamp'), $this->page('Kamp 2025', 'kamp-2025'), $this->page('Kapalı', 'kapali', ['published' => false])];
        $row = fn (int $level, string $label, ?Page $page = null) => ['level' => (string) $level, 'label' => ['tr' => $label], 'url' => null, 'page' => $page === null ? null : (string) $page->id];
        $this->actingAs($this->admin(), 'twill_users');
        $save = fn (array $items) => $this->putJson('/admin/ayarlar/menuler', ['repeaters' => ['header' => $items]]);
        $tree = function (array $items) use (&$tree) {
            return array_map(fn (array $item) => [$item['label'], $item['url'], ...$tree($item['children'])], $items);
        };

        // Altında satır olmayan başlık bir yere gitmez; kaydedilmez.
        $save([$row(0, 'Boş başlık')])->assertUnprocessable();
        $save([$row(0, 'Ne yapıyoruz?', $what), $row(1, 'Girişimcilik'), $row(2, 'Yaz kampı', $camp), $row(3, '2025', $year), $row(1, 'Diğer', $camp), $row(0, 'Kurum'), $row(1, 'Gizli', $hidden)])->assertOk();
        $this->get('/kamp')->assertDontSee('Girişimcilik');
        $this->post('/admin/ayarlar/menuler/yayin')->assertSessionHasNoErrors();

        // Altındaki tek sayfası yayında olmayan "Kurum" başlığı sitede durmaz.
        $this->assertSame([['Ne yapıyoruz?', '/programlar', ['Girişimcilik', null, ['Yaz kampı', '/kamp', ['2025', '/kamp-2025']]], ['Diğer', '/kamp']]], $tree(app(MenuBuilder::class)->items('header')));
        $this->assertSame([false, true, true, true, true, false, true], array_column(app(Settings::class)->live('menuler')['header'], 'child'));

        foreach (array_keys(app(DesignRegistry::class)->family(Family::Header)) as $design) {
            $this->useDesign(['header' => $design]);
            $this->get('/kamp-2025')->assertOk()->assertSeeInOrder(['Ne yapıyoruz?', 'Girişimcilik', 'Yaz kampı', '2025'])->assertDontSee('Kurum')->assertDontSee('href=""', false);
        }
    }

    public function test_an_untranslated_heading_still_holds_its_links(): void
    {
        $page = $this->page('Kamp', 'kamp');
        app(Publisher::class)->saveDraft('menuler', ['header' => [['level' => '0', 'label' => ['en' => 'Programmes'], 'url' => '', 'page' => '', 'file' => ''], ['level' => '1', 'label' => ['tr' => 'Kamp'], 'page' => (string) $page->id, 'url' => '', 'file' => '']]] + app(Settings::class)->live('menuler'));
        app(Publisher::class)->publish(['menuler']);

        $items = app(MenuBuilder::class)->items('header');
        $this->assertSame([['Programmes'], ['Kamp']], [array_column($items, 'label'), array_column($items[0]['children'], 'label')]);
    }

    /** Satırda yalnızca seçilen hedef kalır; eski seçim sessizce bağlantıyı değiştiremez. */
    public function test_a_menu_row_goes_only_where_it_says(): void
    {
        $page = $this->page('Kamp', 'kamp');
        $this->actingAs($this->admin(), 'twill_users');
        $row = fn (string $kind, array $rest = []) => ['kind' => $kind, 'level' => '0', 'label' => ['tr' => 'Satır'], 'url' => 'https://example.com', 'page' => (string) $page->id, ...$rest];
        $save = fn (array $rows, string $place = 'header') => $this->putJson('/admin/ayarlar/menuler', ['repeaters' => [$place => $rows]]);

        $save([$row('sayfa'), $row('adres'), $row('baslik'), $row('sayfa', ['level' => '1'])])->assertOk();
        $this->post('/admin/ayarlar/menuler/yayin')->assertSessionHasNoErrors();
        $this->assertSame(['/kamp', 'https://example.com', null], array_column(app(MenuBuilder::class)->items('header'), 'url'));

        // Hata, kullanıcının gördüğü alanın altına yazılır.
        $save([$row('adres', ['url' => ''])])->assertUnprocessable()->assertSee('repeaters.header.0.url');
        $save([$row('sayfa', ['page' => null])])->assertUnprocessable()->assertSee('repeaters.header.0.page');
        $save([$row('baslik')])->assertUnprocessable()->assertSee('repeaters.header.0.kind');
        $save([$row('baslik')], 'footer')->assertUnprocessable();
    }

    /** v1.0.14 ve öncesinin kayıtları olduğu gibi okunur. */
    public function test_old_menu_rows_keep_their_place(): void
    {
        $page = $this->page('Kurumsal', 'kurumsal');
        $menus = app(SectionRegistry::class)->find('menuler');
        $old = ['header' => [['page' => (string) $page->id, 'label' => ['tr' => 'A'], 'child' => false], ['page' => (string) $page->id, 'label' => ['tr' => 'B'], 'child' => true]]];

        $this->assertSame(['0', '1'], array_column($menus->complete($old)['header'], 'level'));
        $this->assertSame([], $menus->changes($menus->complete($old), $menus->normalized($menus->complete($old))));
    }

    /** WordPress'ten gelen uzun menü de kaydedilir; bağlantı sayısının sınırı yoktur. */
    public function test_a_menu_has_no_link_limit(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->actingAs($this->admin(), 'twill_users');
        $links = array_map(fn (int $i) => ['id' => $i, 'label' => ['tr' => "Bağlantı $i"], 'url' => "https://example.com/$i", 'page' => null], range(1, 120));

        $this->putJson('/admin/ayarlar/menuler', ['repeaters' => ['header' => $links, 'utility' => $links, 'footer' => $links]])->assertOk();
        $this->post('/admin/ayarlar/menuler/yayin')->assertSessionHasNoErrors();
        $this->get('/hakkimizda')->assertOk()->assertSee('https://example.com/120');

        // "Bağlantı ekle" düğmesi de bir sayıdan sonra kapanmaz.
        $this->assertSame(1, preg_match('/<a17-repeater[^>]*name="header"[^>]*>/', $this->get('/admin/ayarlar/menuler')->assertOk()->getContent(), $list));
        $this->assertStringNotContainsString(':max', $list[0]);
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
            ['get', '/admin/ayarlar/genel'],
            ['put', '/admin/ayarlar/genel'],
            ['get', '/admin/ayarlar/genel/yayin'],
            ['post', '/admin/ayarlar/gorunum/yayin'],
            ['put', '/admin/ayarlar/menuler'],
            ['put', '/admin/ayarlar/yetkiler'],
            ['get', '/admin/ayarlar/eposta'],
            ['post', '/admin/ayarlar/gizlilik/surum/1'],
            ['get', '/admin/tercih-kayitlari'],
            ['delete', '/admin/tercih-kayitlari/suresi-dolan'],
            ['post', '/admin/baglanti-sina/ga4'],
            ['post', '/admin/eposta-dene'],
            ['get', '/admin/gecmis'],
            ['get', '/admin/ayar-paketi/indir'],
            ['post', '/admin/ayar-paketi/uygula'],
            ['get', '/admin/forms'],
            ['post', '/admin/forms'],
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

    public function test_admin_can_open_every_section(): void
    {
        $redirect = $this->redirectRule('/a', '/b')->id;
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $page = $this->page('Deneme', 'deneme');
        $article = $this->article('Haber', 'haber');
        $this->actingAs($this->admin(), 'twill_users');
        $paths = ['', '/pages', "/pages/$page->id/edit", '/articles', "/articles/$article->id/edit", '/forms', '/forms/1/edit', '/redirects', "/redirects/$redirect/edit", '/users', '/tasarim-kutuphanesi',
            '/tercih-kayitlari', '/gecmis', '/gecmis?bolum=genel', '/ayar-paketi', '/onizle', '/onizleme'];

        foreach (app(SectionRegistry::class)->all() as $key => $section) {
            array_push($paths, "/ayarlar/$key", "/ayarlar/$key/yayin", "/ayarlar/$key/surum/1");
        }

        foreach ($paths as $path) {
            $response = $this->get("/admin$path");
            $this->assertSame(200, $response->status(), $path.' '.$response->exception?->getMessage());
            $response->assertDontSee('twill::lang');
        }
    }
}
