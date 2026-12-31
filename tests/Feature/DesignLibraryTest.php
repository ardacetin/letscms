<?php

namespace Tests\Feature;

use A17\Twill\Models\Block;
use A17\Twill\Models\Media;
use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\Article;
use App\Models\Menu;
use App\Models\Page;
use App\Repositories\MenuRepository;
use App\Site\Site;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\TestCase;

class DesignLibraryTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;

    private const CATEGORIES = [
        ['key' => 'kent', 'label' => ['tr' => 'Kent', 'en' => 'City']],
        ['key' => 'deniz', 'label' => ['tr' => 'Deniz']],
    ];

    private const SERVICES = [
        'search' => ['action' => 'https://arama.example.com', 'field' => 'q'],
        'newsletter' => ['action' => 'https://bulten.example.com', 'field' => 'email'],
        'donation' => ['url' => 'https://bagis.example.com'],
    ];

    private function payload(array $blocks): array
    {
        return [
            'title' => ['tr' => 'Ana sayfa'],
            'slug' => ['tr' => 'ana-sayfa'],
            'template' => 'home',
            'published' => true,
            'languages' => [['value' => 'tr', 'published' => true], ['value' => 'en', 'published' => false]],
            'blocks' => $blocks,
        ];
    }

    private function home(array $blocks = []): Page
    {
        return $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home', 'blocks' => $blocks]);
    }

    public function test_library_holds_ten_headers_eight_footers_fifteen_heroes_and_ten_cards(): void
    {
        $registry = app(DesignRegistry::class);

        // PHP yinelenen dizi anahtarını sessizce ezer; kimlikler kaynaktan da sayılır.
        preg_match_all("/^\s+'((?:header|footer|hero|card)-[a-z]+)' => /m", file_get_contents(config_path('designs.php')), $written);
        $this->assertCount(43, $written[1]);
        $this->assertCount(43, array_unique($written[1]));

        foreach ([[Family::Header, 10], [Family::Footer, 8], [Family::Hero, 15], [Family::Card, 10]] as [$family, $count]) {
            $designs = $registry->family($family);

            $this->assertCount($count, $designs);
            $this->assertCount($count, array_unique(array_column($designs, 'name')));
            $this->assertCount($count, array_unique(array_column($designs, 'view')));
            $this->assertArrayHasKey($registry->safeDefault($family), $designs);

            // Kayıtsız dosya veya dosyasız kayıt kalmaz.
            $this->assertEqualsCanonicalizing(
                array_map(fn (string $id) => substr($id, strlen($family->value) + 1).'.blade.php', array_keys($designs)),
                array_map('basename', glob(resource_path("views/components/designs/$family->value/*.blade.php"))),
            );
        }
    }

    public function test_every_design_describes_its_data_and_empty_behaviour(): void
    {
        $labels = config('designs.field_labels');

        foreach (app(DesignRegistry::class)->all() as $id => $design) {
            foreach (['name', 'description', 'empty', 'content'] as $text) {
                $this->assertNotSame('', trim($design[$text]), "$id: $text");
            }

            $this->assertNotEmpty($design['fields'], $id);
            $this->assertSame([], array_diff($design['required'], $design['fields']), $id);
            $this->assertSame([], array_diff($design['fields'], array_keys($labels)), $id);
        }

        foreach (array_keys(config('designs.fonts')) as $font) {
            foreach ((new SiteDesign(app(DesignRegistry::class), ['tokens' => ['font-body' => $font]]))->fontEntries() as $entry) {
                $this->assertFileExists(base_path($entry), $font);
            }
        }
    }

    public static function editorDesigns(): array
    {
        $ids = array_keys((require dirname(__DIR__, 2).'/config/designs.php')['items']);
        $pick = fn (string $family) => array_filter($ids, fn (string $id) => str_starts_with($id, "$family-"));

        return [
            'açılış alanları' => ['hero', array_values($pick('hero'))],
            'haber kartları' => ['latestnews', array_values($pick('card'))],
        ];
    }

    #[DataProvider('editorDesigns')]
    public function test_editor_can_save_every_open_design_from_the_panel(string $block, array $ids): void
    {
        $this->useDesign(categories: self::CATEGORIES);
        $home = $this->home();
        $this->article('Kıyı yolu açıldı', 'kiyi-yolu', ['category' => 'kent']);
        $this->actingAs($this->editor(), 'twill_users');

        foreach ($ids as $id) {
            $this->putJson("/admin/pages/$home->id", $this->payload([
                $this->block(1, $block, ['design' => $id, 'title' => ['tr' => 'Başlık burada']]),
            ]))->assertOk();

            $this->assertSame($id, Block::query()->where('blockable_id', $home->id)->sole()->input('design'));
            $this->get('/')->assertOk()->assertSee('Başlık burada')->assertSee($block === 'hero' ? 'Başlık burada' : 'Kıyı yolu açıldı');
        }
    }

    public function test_server_rejects_unknown_and_closed_designs(): void
    {
        $this->useDesign(['hero' => ['default' => 'hero-text', 'allowed' => ['hero-text', 'hero-split']]]);
        $home = $this->home();
        $this->actingAs($this->editor(), 'twill_users');

        foreach (['hero-cover', 'card-text', '../../layouts/site', 'yok'] as $id) {
            $this->putJson("/admin/pages/$home->id", $this->payload([
                $this->block(1, 'hero', ['design' => $id, 'title' => ['tr' => 'X']]),
            ]))->assertUnprocessable();
        }

        $form = $this->get("/admin/pages/$home->id/edit")->assertOk()->getContent();
        $name = fn (string $id) => trim(json_encode(config("designs.items.$id.name")), '"');
        $this->assertStringContainsString($name('hero-split'), html_entity_decode($form));
        $this->assertStringNotContainsString($name('hero-cover'), html_entity_decode($form));
    }

    public function test_switching_the_design_and_back_keeps_texts_media_and_rows(): void
    {
        $this->useDesign();
        $home = $this->home();
        $this->actingAs($this->editor(), 'twill_users');
        $this->post('/admin/media-library/medias', [
            'qqfilename' => 'iskele.jpg', 'qqfile' => UploadedFile::fake()->image('iskele.jpg', 40, 30),
            'unique_folder_name' => 'deneme', 'width' => 40, 'height' => 30,
        ], ['Accept' => 'application/json'])->assertOk();
        $media = Media::query()->sole();

        $save = fn (string $design) => $this->putJson("/admin/pages/$home->id", $this->payload([array_replace(
            $this->block(1, 'hero', [
                'design' => $design,
                'title' => ['tr' => 'Açık hava havuzu'],
                'event_place' => ['tr' => 'Kuzey rıhtımı'],
                'campaign_goal' => 750000,
            ]),
            [
                'medias' => ['hero_image' => [['id' => $media->id, 'crops' => [], 'metadatas' => ['custom' => ['altText' => null, 'caption' => null, 'video' => null]]]]],
                'blocks' => ['facts' => [[
                    'type' => 'dynamic-repeater-facts',
                    'content' => ['value' => ['tr' => '2.150 m²'], 'label' => ['tr' => 'Alan']],
                ] + $this->block(2, 'facts', [])]],
            ],
        )]))->assertOk();

        $save('hero-project');
        $this->get('/')->assertSee('2.150 m²')->assertDontSee('Kuzey rıhtımı');

        // Metin ağırlıklı görünüm görseli ve kısa bilgileri göstermez ama silmez.
        $save('hero-text');
        $this->get('/')->assertSee('Açık hava havuzu')->assertDontSee('2.150 m²')->assertDontSee('<img', false);

        $block = Block::query()->where('blockable_id', $home->id)->whereNull('parent_id')->sole();
        $this->assertSame('Kuzey rıhtımı', $block->content['event_place']['tr']);
        $this->assertSame(750000, $block->content['campaign_goal']);
        $this->assertSame([$media->id], $block->medias->pluck('id')->unique()->values()->all());
        $this->assertCount(1, $block->children);

        $save('hero-project');
        $this->get('/')->assertSee('2.150 m²')->assertSee('<img', false);
    }

    /** Twill, gizlenen alanı yalnızca keepAlive varsa bellekte tutar. */
    public function test_hidden_fields_stay_alive_in_the_panel_form(): void
    {
        $home = $this->home();
        $form = $this->actingAs($this->editor(), 'twill_users')->get("/admin/pages/$home->id/edit")->getContent();

        $this->assertGreaterThan(5, substr_count($form, 'keep-alive'));
    }

    public function test_theme_file_decides_header_and_footer(): void
    {
        $this->home();
        $registry = app(DesignRegistry::class);

        foreach ([Family::Header, Family::Footer] as $family) {
            $seen = [];

            foreach (array_keys($registry->family($family)) as $id) {
                $this->useSite('deneme', ['design' => [$family->value => $id], 'services' => self::SERVICES, 'categories' => self::CATEGORIES]);
                $html = $this->get('/')->assertOk()->getContent();
                preg_match("#<$family->value.*</$family->value>#s", $html, $part);
                $this->assertNotEmpty($part, $id);
                $seen[] = $part[0];
            }

            $this->assertCount(count($seen), array_unique($seen));
        }
    }

    public function test_site_specific_card_is_used_only_by_its_own_site(): void
    {
        $this->article('Tek haber', 'tek-haber');
        $this->home([$this->block(1, 'latestnews', ['title' => ['tr' => 'Haberler']])]);
        $design = ['design' => ['card' => ['default' => 'card-stacked']]];

        $this->useSite('birinci', $design, [
            'components/designs/card/stacked.blade.php' => '@foreach ($articles as $article)<p class="ozel-kart">{{ $article->title }}</p>@endforeach',
        ]);
        $this->get('/')->assertOk()->assertSee('<p class="ozel-kart">Tek haber</p>', false);

        $this->useSite('ikinci', $design);
        $this->get('/')->assertOk()->assertSee('Tek haber')->assertDontSee('ozel-kart');
    }

    public function test_old_or_missing_selection_uses_the_site_default(): void
    {
        $this->useDesign([
            'header' => 'header-eski',
            'hero' => ['default' => 'hero-text', 'allowed' => ['hero-text']],
            'card' => ['default' => 'card-kaldirildi', 'allowed' => ['card-kaldirildi']],
        ]);
        $design = app(SiteDesign::class);

        $this->assertSame('header-inline', $design->default(Family::Header));
        $this->assertSame('hero-text', $design->resolve(Family::Hero, 'hero-eski'));
        $this->assertSame('hero-text', $design->resolve(Family::Hero, 'hero-cover'));
        $this->assertSame('hero-text', $design->resolve(Family::Hero));
        $this->assertSame('card-stacked', $design->default(Family::Card));
        $this->assertCount(3, $design->errors());

        // Kütüphane eklenmeden önce kaydedilmiş blokta "design" alanı yoktur.
        $this->home([$this->block(1, 'hero', ['title' => ['tr' => 'Eski kayıt']])]);
        $this->get('/')->assertOk()->assertSee('Eski kayıt');
        $this->artisan('site:check')->assertFailed()->expectsOutputToContain('header-eski');
    }

    public function test_missing_view_file_falls_back_to_the_family_default(): void
    {
        config(['designs.items.card-text.view' => 'components.designs.card.silinmis']);

        $this->assertSame('components.designs.card.stacked', app(SiteDesign::class)->view(Family::Card, 'card-text'));
    }

    public function test_unknown_site_key_stops_instead_of_using_another_site(): void
    {
        $this->home();
        $this->useSite('birinci');
        $this->app->instance(Site::class, new Site('ikinci', config('site.path')));

        $this->get('/')->assertStatus(503);
    }

    public function test_unconnected_services_leave_no_dead_controls(): void
    {
        $this->home([$this->block(1, 'hero', ['design' => 'hero-search', 'title' => ['tr' => 'Ne arıyorsunuz?']])]);

        foreach ([['header-search', 'footer-newsletter'], ['header-donation', 'footer-donation']] as [$header, $footer]) {
            $chrome = ['header' => $header, 'footer' => $footer];

            $this->useDesign($chrome, self::SERVICES);
            $connected = $this->get('/')->assertOk()->getContent();
            $this->assertStringContainsString('https://arama.example.com', $connected);
            $this->assertStringContainsString($header === 'header-search' ? 'https://bulten.example.com' : 'https://bagis.example.com', $connected);

            $this->useDesign($chrome);
            $this->get('/')->assertOk()->assertDontSee('<form', false)->assertDontSee('type="search"', false)->assertDontSee('Bağış yap')->assertDontSee('Bültene kaydol');
        }
    }

    public function test_only_safe_service_addresses_and_theme_values_are_accepted(): void
    {
        $design = $this->useDesign(['tokens' => [
            'color-brand' => '#0e4a4f',
            'color-ink' => 'red;} body{display:none',
            'font-body' => '../../secret',
            'bilinmeyen' => '1rem',
        ]], ['search' => ['action' => 'javascript:alert(1)'], 'donation' => ['url' => 'http://example.com']]);

        $this->assertSame(['color-brand' => '#0e4a4f'], $design->tokens());
        $this->assertNull($design->service('search'));
        $this->assertNull($design->service('donation'));
        $this->assertCount(5, $design->errors());
    }

    public function test_news_page_filters_by_category(): void
    {
        $this->useDesign(categories: self::CATEGORIES);
        $this->page('Haberler', 'haberler', ['template' => 'news']);
        $this->article('Meydan açıldı', 'meydan', ['category' => 'kent']);
        $this->article('Su berraklaştı', 'su', ['category' => 'deniz']);

        $this->get('/haberler')->assertOk()->assertSee('Meydan açıldı')->assertSee('Su berraklaştı');
        $this->get('/haberler?kategori=kent')->assertOk()->assertSee('Meydan açıldı')->assertDontSee('Su berraklaştı');
        $this->get('/haberler?kategori=yok')->assertNotFound();
    }

    public function test_editor_picks_category_and_news_list_design_on_the_server(): void
    {
        $this->useDesign(['card' => ['default' => 'card-text', 'allowed' => ['card-text', 'card-digest']]], categories: self::CATEGORIES);
        $page = $this->page('Haberler', 'haberler', ['template' => 'news']);
        $article = $this->article('Meydan açıldı', 'meydan');
        $this->actingAs($this->editor(), 'twill_users');

        $news = ['title' => ['tr' => 'Haberler'], 'slug' => ['tr' => 'haberler'], 'template' => 'news'] + $this->payload([]);
        $this->putJson("/admin/pages/$page->id", ['card_design' => 'card-digest'] + $news)->assertOk();
        $this->assertSame('card-digest', $page->refresh()->card_design);
        $this->putJson("/admin/pages/$page->id", ['card_design' => 'card-cover'] + $news)->assertUnprocessable();

        $fields = ['title' => ['tr' => 'Meydan açıldı'], 'slug' => ['tr' => 'meydan'], 'type' => 'news', 'publish_start_date' => now()->subDay()->toDateTimeString()] + $this->payload([]);
        $this->putJson("/admin/articles/$article->id", ['category' => 'deniz', 'author_name' => 'Derya Güney'] + $fields)->assertOk();
        $this->assertSame(['deniz', 'Derya Güney'], [Article::query()->sole()->category, Article::query()->sole()->author_name]);
        $this->putJson("/admin/articles/$article->id", ['category' => 'yok'] + $fields)->assertUnprocessable();
    }

    public function test_menu_children_open_under_their_parent(): void
    {
        $this->useDesign(['header' => 'header-mega']);
        $this->home();
        $reference = fn (Page $page) => ['page' => [['id' => $page->id, 'endpointType' => 'pages']]];
        $menu = Menu::query()->where('key', 'header')->firstOrFail();

        app(MenuRepository::class)->update($menu->id, ['repeaters' => ['items' => [
            ['id' => 1, 'label' => [], 'browsers' => $reference($this->page('Kent', 'kent'))],
            ['id' => 2, 'label' => [], 'child' => true, 'description' => ['tr' => 'Dokuz kilometre'], 'browsers' => $reference($this->page('Kıyı yolu', 'kiyi-yolu'))],
            ['id' => 3, 'label' => [], 'browsers' => $reference($this->page('Projeler', 'projeler'))],
        ]]]);

        $this->get('/')->assertOk()->assertSeeInOrder(['data-dropdown', 'Kent', 'Kıyı yolu', 'Dokuz kilometre', 'Projeler'], false);
    }
}
