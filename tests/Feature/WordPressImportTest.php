<?php

namespace Tests\Feature;

use A17\Twill\Models\File as LibraryFile;
use A17\Twill\Models\Media;
use A17\Twill\Models\User;
use App\Backup\Backups;
use App\Design\DesignRegistry;
use App\Design\SiteDesign;
use App\Http\Requests\Twill\ArticleRequest;
use App\Http\Requests\Twill\PageRequest;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Form;
use App\Models\Page;
use App\Models\SettingLog;
use App\Models\Term;
use App\Models\Type;
use App\Models\WebhookDelivery;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Repositories\PageRepository;
use App\Settings\Secrets;
use App\Settings\Settings;
use App\Webhook\Event;
use App\WordPress\Fetcher;
use App\WordPress\Files;
use App\WordPress\Importer;
use App\WordPress\Plan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\Support\WordPressFile;
use Tests\TestCase;
use ZipArchive;

class WordPressImportTest extends TestCase
{
    use MakesContent, ManagesSettings;

    private const SCREEN = '/admin/wordpress-aktarimi';

    private const SITE = WordPressFile::SITE;

    private string $root;

    private ?User $boss = null;

    /** @var array<string, list<string>> */
    private array $addresses = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/wp-test-'.getmypid().'-'.uniqid();
        File::makeDirectory($this->root);
        $this->app->when(Files::class)->needs('$directory')->give($this->root.'/aktarim');
        $this->app->when(Backups::class)->needs('$directory')->give($this->root.'/yedekler');
        Storage::fake(config('twill.file_library.disk'));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->root));
        $this->app->bind(Fetcher::class, fn () => new class(fn (string $host) => $this->addresses[$host] ?? ['93.184.216.34']) extends Fetcher
        {
            public function __construct(private readonly \Closure $lookup) {}

            protected function addresses(string $host): array
            {
                return ($this->lookup)($host);
            }
        });
        Http::preventStrayRequests();
    }

    public function test_a_whole_site_moves_with_its_addresses_media_menus_and_forms(): void
    {
        $this->fakeMedia();
        $file = (new WordPressFile)
            ->attachment(10, 'salon.jpg', ['meta' => ['_wp_attachment_image_alt' => 'Boş salon'], 'excerpt' => 'Ana salon'])
            ->attachment(11, 'bahce-scaled.jpg')
            ->attachment(12, 'rapor.pdf')
            ->attachment(13, 'tanitim.mp4')
            ->add(20, 'page', 'Ana Sayfa', self::SITE.'/', '<!-- wp:paragraph --><p>Hoş geldiniz</p><!-- /wp:paragraph -->', ['slug' => 'ana-sayfa'])
            ->add(21, 'page', 'Blog', self::SITE.'/blog/')
            // Alt sayfa, üst sayfasından önce geliyor.
            ->add(22, 'page', 'Ekibimiz', self::SITE.'/kurumsal/ekibimiz/', '<p>Ekip metni</p>', ['parent' => 23])
            ->add(23, 'page', 'Kurumsal', self::SITE.'/kurumsal/', $this->gutenberg(), ['meta' => ['_yoast_wpseo_title' => '%%title%% %%sep%% %%sitename%%', '_yoast_wpseo_metadesc' => 'Kurumsal: %%sitename%%', '_wp_old_slug' => 'hakkimizda', 'bolge' => 'Marmara', '_edit_lock' => '1:1']])
            ->add(24, 'page', 'Gizli plan', self::SITE.'/gizli-plan/', '<p>Plan</p>', ['password' => 'eski-parola'])
            ->add(30, 'post', 'Salonumuz yenilendi', self::SITE.'/2024/03/salonumuz-yenilendi/', "İlk paragraf.\n\n[caption id=\"attachment_10\" width=\"300\"]<img class=\"wp-image-10\" src=\"".self::SITE."/wp-content/uploads/2024/03/salon-300x200.jpg\" alt=\"Salonun içi\" /> Yeni salon[/caption]\n\nAyrıntı <a href=\"".self::SITE.'/kurumsal/ekibimiz/">ekip sayfasında</a>, <a href="'.self::SITE.'/wp-content/uploads/2024/03/salon.jpg">fotoğrafta</a>.',
                ['slug' => 'salonumuz-yenilendi', 'terms' => [['category', 'etkinlikler', 'Etkinlikler'], ['post_tag', 'salon', 'Salon']], 'meta' => ['_thumbnail_id' => 11], 'comments' => 2])
            ->add(31, 'post', 'Yarım yazı', self::SITE.'/?p=31', 'Taslak metin', ['status' => 'draft', 'slug' => ''])
            ->add(32, 'post', 'Çöp yazı', self::SITE.'/?p=32', 'x', ['status' => 'trash'])
            ->add(33, 'post', 'Gelecek yazı', self::SITE.'/?p=33', 'x y', ['status' => 'future', 'slug' => 'gelecek-yazi', 'date' => '2090-01-01 08:00:00'])
            ->add(40, 'shop_order', 'Sipariş', self::SITE.'/?p=40', 'Müşteri adı')
            ->add(41, 'wp_block', 'Ortak kutu', self::SITE.'/?p=41', '<p>Ortak kutu metni</p>')
            ->add(50, 'wpcf7_contact_form', 'İletişim formu', self::SITE.'/?p=50', '', ['meta' => ['_hash' => 'ab12cd3ffffffffffff', '_form' => "<label> Adınız\n[text* your-name] </label>\n<label> E-posta\n[email* your-email] </label>\nKonu [select konu \"Üyelik\" \"Bağış\"]\n[acceptance kabul] Metni okudum [/acceptance]\n[submit \"Gönder\"]", '_mail' => 'a:1:{s:9:"recipient";s:16:"bilgi@ornek.test";}']])
            ->menuItem(60, 'ana-menu', '', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 23])
            ->menuItem(61, 'ana-menu', 'Ekip', 2, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 22], parent: 60)
            ->menuItem(62, 'ana-menu', 'Bağış', 3, ['_menu_item_url' => 'https://bagis.example.net/'])
            ->menuItem(64, 'ana-menu', 'Yayınlar', 4, ['_menu_item_url' => '#'])
            ->menuItem(65, 'ana-menu', 'Faaliyet raporu', 5, ['_menu_item_url' => self::SITE.'/wp-content/uploads/2024/03/rapor.pdf'], parent: 64)
            ->menuItem(66, 'ana-menu', 'Etkinlikler', 6, ['_menu_item_type' => 'taxonomy', '_menu_item_object' => 'category'])
            ->menuItem(63, 'footer', 'Kurumsal', 1, ['_menu_item_url' => self::SITE.'/kurumsal/']);

        $this->draftSettings('genel', ['phone' => '0212 000 00 00']);
        $import = $this->import($file->xml());

        // Sayfa ağacı, düzenler ve yayın durumu.
        $about = $this->pageOf(23);
        $team = $this->pageOf(22);
        $this->assertSame($about->id, $team->parent_id);
        $this->assertSame('home', $this->pageOf(20)->template);
        $this->assertSame('news', $this->pageOf(21)->template);
        $this->assertFalse((bool) $this->pageOf(24)->published);
        $this->get('/')->assertOk()->assertSee('Hoş geldiniz');
        $this->get('/kurumsal/ekibimiz')->assertOk()->assertSee('Ekip metni');
        $this->assertSame('', (string) $about->seo_title);
        $this->assertSame('Kurumsal: Eski Dernek', $about->seo_description);

        // Gutenberg blokları sitenin bloklarına dönüşür.
        $this->assertSame(['app-richtext', 'app-gallery', 'app-table', 'app-quote', 'app-accordion', 'app-documents', 'app-columns', 'app-textimage', 'app-richtext', 'app-form', 'app-textimage', 'app-richtext'],
            $about->blocks->whereNull('parent_id')->sortBy('position')->pluck('type')->all());
        $this->get('/kurumsal')->assertOk()->assertSeeInOrder(['Giriş metni bölüm</p>', '<h3>Ara başlık</h3>', 'Salonun önü', '<table', 'Alıntı sözü', 'Soru bir', 'Faaliyet raporu', 'Sol sütun', 'Yandaki metin', 'Ortak kutu metni'], false)
            ->assertDontSee('wp:')->assertDontSee('[contact-form')->assertDontSee('alert(1)')->assertDontSee('uploads/2024');

        // Haber: kategori, kapak, yazar, tarih, eski adres ve iç bağlantı.
        $article = Article::query()->whereHas('translations', fn ($query) => $query->where('title', 'Salonumuz yenilendi'))->firstOrFail();
        $this->assertSame(['etkinlikler', 'Ayşe Örnek', '2024-03-05 09:30:00'], [$article->category, $article->author_name, $article->publish_start_date->format('Y-m-d H:i:s')]);
        $this->assertContains('etkinlikler', array_column(app(Settings::class)->live('icerik')['categories'], 'slug'));
        $this->assertNotNull($article->imageObject('cover'));
        $this->assertStringStartsWith('İlk paragraf.', $article->summary);
        $this->get('/blog/salonumuz-yenilendi')->assertOk()->assertSee('href="/kurumsal/ekibimiz"', false)
            // Görsele verilen bağlantı, imza istemeyen asıl dosyaya gider.
            ->assertSee('href="'.parse_url(Storage::disk(config('twill.media_library.disk'))->url(Media::query()->where('filename', 'salon.jpg')->value('uuid')), PHP_URL_PATH).'"', false)
            ->assertSee('alt="Salonun içi"', false)->assertSee('Yeni salon');
        $this->get('/2024/03/salonumuz-yenilendi')->assertRedirect('/blog/salonumuz-yenilendi')->assertStatus(301);
        $this->get('/hakkimizda')->assertRedirect('/kurumsal');
        $this->get('/category/etkinlikler')->assertRedirect('/blog');
        $this->assertFalse((bool) Article::query()->whereHas('translations', fn ($query) => $query->where('title', 'Yarım yazı'))->firstOrFail()->published);
        $this->get('/blog/gelecek-yazi')->assertNotFound();

        // Medya: görsel ve belge alınır, video raporda kalır.
        $this->assertSame(2, Media::query()->count());
        $this->assertSame('Boş salon', Media::query()->where('filename', 'salon.jpg')->firstOrFail()->alt_text['tr']);
        $this->assertSame(['rapor.pdf'], LibraryFile::query()->pluck('filename')->all());
        $this->assertSame(WordPressRecord::FAILED, $this->record(13)->status);

        // Form, alıcısı ve sorularıyla.
        $form = Form::query()->findOrFail($this->record(50)->target_id);
        $this->assertSame('bilgi@ornek.test', $form->recipients);
        $this->assertSame(['ad', 'eposta', 'liste', 'onay'], array_map(fn ($type) => $type->value, array_column($form->rows('tr'), 'type')));

        // Menü içerikle birlikte yayımlanır; site adı yalnızca taslaktadır.
        $menu = app(Settings::class)->live('menuler');
        $this->assertSame([
            ['Kurumsal', (string) $about->id, false], ['Ekip', (string) $team->id, true], ['Bağış', '', false],
            ['Yayınlar', '', false], ['Faaliyet raporu', '', true], ['Etkinlikler', (string) $this->pageOf(21)->id, false],
        ], array_map(fn (array $row) => [$row['label']['tr'], (string) $row['page'], (bool) $row['child']], $menu['header']));
        // WordPress'te "#" adresli başlık bir yere gitmez, altındakini açar.
        $this->assertSame([null, (string) LibraryFile::query()->value('id')], array_column(array_slice($menu['header'], 3, 2), 'file'));
        $this->assertSame('https://bagis.example.net/', $menu['header'][2]['url']);
        $this->assertSame((string) $about->id, (string) $menu['footer'][0]['page']);
        $this->assertNull(app(Settings::class)->draft('menuler'));
        $this->assertSame(['Eski Dernek', '0212 000 00 00'], [app(Settings::class)->draft('genel')['name'], app(Settings::class)->draft('genel')['phone']]);
        $this->assertNotSame('Eski Dernek', app(Settings::class)->live('genel')['name']);

        // Rapor ve temizlik: ham içerik, kişi bilgisi ve dosya kalmaz.
        $this->assertSame('bitti', $import->refresh()->status);
        $this->assertDirectoryDoesNotExist($this->root.'/aktarim');
        $this->assertSame(0, WordPressRecord::query()->whereNotNull('data')->count());
        $stored = json_encode([DB::table('wordpress_imports')->get(), DB::table('wordpress_records')->get(), SettingLog::query()->get()]);

        foreach (['yorumcu@example.com', 'ayse@example.com', 'eski-parola', 'Müşteri adı'] as $secret) {
            $this->assertStringNotContainsString($secret, $stored);
        }

        $this->get(self::SCREEN)->assertOk()->assertSee('Son aktarım')->assertSee('2 yorum aktarılmadı')->assertSee('1 etiket aktarılmadı')->assertSee('shop_order (1)')->assertSee('Parolayla korunuyordu')->assertSee('tanitim');
        $this->assertSame(['wordpress-basla', 'wordpress-bitti'], SettingLog::query()->where('section', 'wordpress')->orderBy('id')->pluck('action')->all());
        $this->assertCount(1, File::glob($this->root.'/yedekler/*-aktarim.zip'));
    }

    private function gutenberg(): string
    {
        $uploads = self::SITE.'/wp-content/uploads/2024/03';

        return <<<HTML
            <!-- wp:paragraph --><p>Giriş metni <a href="#bolum">bölüm</a></p><!-- /wp:paragraph -->
            <!-- wp:heading {"level":4} --><h4 class="wp-block-heading">Ara başlık</h4><!-- /wp:heading -->
            <!-- wp:image {"id":10} --><figure class="wp-block-image"><img src="$uploads/salon-1024x683.jpg" alt="Salonun önü" class="wp-image-10"/><figcaption>Giriş</figcaption></figure><!-- /wp:image -->
            <!-- wp:gallery --><figure class="wp-block-gallery"><figure class="wp-block-image"><img src="$uploads/bahce-300x200.jpg" alt=""/></figure></figure><!-- /wp:gallery -->
            <!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>Yıl</th><th>Üye</th></tr></thead><tbody><tr><td>2023</td><td>120</td></tr></tbody></table><figcaption>Üye sayısı</figcaption></figure><!-- /wp:table -->
            <!-- wp:quote --><blockquote class="wp-block-quote"><p>Alıntı sözü</p><cite>Bir Kişi</cite></blockquote><!-- /wp:quote -->
            <!-- wp:details --><details class="wp-block-details"><summary>Soru bir</summary><p>Yanıt bir</p></details><!-- /wp:details -->
            <!-- wp:details --><details class="wp-block-details"><summary>Soru iki</summary><p>Yanıt iki</p></details><!-- /wp:details -->
            <!-- wp:file --><div class="wp-block-file"><a href="$uploads/rapor.pdf">Faaliyet raporu</a><a href="$uploads/rapor.pdf" class="wp-block-file__button" download>İndir</a></div><!-- /wp:file -->
            <!-- wp:columns --><div class="wp-block-columns"><div class="wp-block-column"><h3>Sol sütun</h3><p>Sol</p></div><div class="wp-block-column"><h3>Sağ sütun</h3><p>Sağ</p></div></div><!-- /wp:columns -->
            <!-- wp:media-text {"mediaId":10} --><div class="wp-block-media-text"><figure class="wp-block-media-text__media"><img src="$uploads/salon.jpg" alt="" class="wp-image-10"/></figure><div class="wp-block-media-text__content"><p>Yandaki metin</p></div></div><!-- /wp:media-text -->
            <!-- wp:block {"ref":41} /-->
            <!-- wp:shortcode -->[contact-form-7 id="ab12cd3" title="İletişim formu"]<!-- /wp:shortcode -->
            <!-- wp:embed --><figure class="wp-block-embed"><div class="wp-block-embed__wrapper">
            https://www.youtube.com/watch?v=dQw4w9WgXcQ
            </div></figure><!-- /wp:embed -->
            <script>alert(1)</script>
            [bilinmeyen_kod renk="mavi"]Kodun içindeki metin[/bilinmeyen_kod]
            HTML;
    }

    public function test_page_builders_wpforms_and_block_menus_are_read(): void
    {
        $this->fakeMedia();
        $uploads = self::SITE.'/wp-content/uploads/2024/03';
        $form = json_encode(['fields' => [
            ['type' => 'name', 'label' => 'Ad Soyad', 'required' => '1'], ['type' => 'radio', 'label' => 'Konu', 'choices' => [['label' => 'Burs'], ['label' => 'Üyelik']]], ['type' => 'html', 'label' => 'x'],
        ], 'settings' => ['submit_text' => 'Yolla', 'notifications' => ['1' => ['email' => 'form@ornek.test']]]], JSON_UNESCAPED_UNICODE);
        $file = (new WordPressFile)
            ->attachment(10, 'salon.jpg')
            ->add(1, 'page', 'Bakery', self::SITE.'/bakery/', '[vc_row][vc_column][vc_column_text]<p>Bakery metni</p>[/vc_column_text][vc_single_image image="10"][vc_btn title="Katılın" link="url:https%3A%2F%2Fkatil.example.net%2F|target:_blank"][/vc_column][/vc_row]')
            ->add(2, 'page', 'Divi', self::SITE.'/divi/', '[et_pb_section][et_pb_row][et_pb_column type="4_4"][et_pb_text]<p>Divi metni</p>[/et_pb_text][et_pb_toggle title="Soru"]Yanıt[/et_pb_toggle][/et_pb_column][/et_pb_row][/et_pb_section]', ['meta' => ['_yoast_wpseo_meta-robots-noindex' => '1']])
            ->add(3, 'page', 'Elementor', self::SITE.'/elementor/', "<div class=\"elementor\"><section><div class=\"elementor-widget\"><h2>Başlık</h2></div><div><p>Elementor metni</p></div><div><img src=\"$uploads/salon-1024x683.jpg\" width=\"1024\"></div></section></div>[wpforms id=\"5\"]")
            ->add(5, 'wpforms', 'Başvuru', self::SITE.'/?p=5', $form)
            ->add(6, 'wp_navigation', 'Gezinme', self::SITE.'/?p=6', '<!-- wp:navigation-link {"label":"Divi","type":"page","id":2,"kind":"post-type"} /--><!-- wp:navigation-submenu {"label":"Diğer","url":"#","kind":"custom"} --><!-- wp:navigation-link {"label":"Elementor","type":"page","id":3,"kind":"post-type"} /--><!-- /wp:navigation-submenu -->');
        $this->import($file->xml());

        $this->get('/bakery')->assertOk()->assertSeeInOrder(['Bakery metni', 'class="media', 'href="https://katil.example.net/"', 'Katılın'], false)->assertDontSee('vc_');
        $this->get('/divi')->assertOk()->assertSeeInOrder(['Divi metni', 'Soru', 'Yanıt'])->assertSee('noindex')->assertDontSee('et_pb');
        $this->get('/elementor')->assertOk()->assertSeeInOrder(['Başlık', 'Elementor metni', 'Ad Soyad', 'Üyelik', 'Yolla']);
        $this->assertSame([1, 'form@ornek.test'], [Media::query()->count(), Form::query()->findOrFail($this->record(5)->target_id)->recipients]);
        $this->assertSame([['Divi', 2, false], ['Diğer', 0, false], ['Elementor', 3, true]], array_map(fn (array $row) => [
            $row['label']['tr'], (int) substr(WordPressRecord::query()->where(['type' => 'page', 'target_id' => $row['page']])->value('source'), 3), (bool) $row['child'],
        ], app(Settings::class)->live('menuler')['header']));
    }

    /** Sayfa oluşturucunun sitede ürettiği HTML; dışa aktarım dosyasında yalnızca kısa kodları vardır. */
    private function built(string $extra = ''): string
    {
        $uploads = self::SITE.'/wp-content/uploads/2024/03';
        $row = fn (string $style, string $columns) => "<div class=\"wpb_row vc_row\" style=\"$style\"><div class=\"row-bg-wrap\"><div class=\"row-bg\"></div></div><div class=\"row_col_wrap_12\">$columns</div></div>";
        $column = fn (int $width, string $html) => "<div class=\"vc_col-sm-$width wpb_column\"><div class=\"wpb_wrapper\">$html</div></div>";

        return $row('padding-top: 0px; --row-bg-color: #0b3d2e', $column(12, "<img src=\"$uploads/salon-1024x683.jpg\" width=\"1200\" height=\"800\" alt=\"Açılış\">"))
            .$row('padding-top: 80px; padding-bottom: 80px', $column(3, '<h3>Kimler için?</h3>').$column(9, '<ul><li>Gönüllüler</li></ul>'))
            .$row('', $column(6, "<a href=\"https://ortak.example.net/\"><img src=\"$uploads/bahce.jpg\" width=\"300\" alt=\"Ortak\"></a>").$column(6, '<p>Sağdaki metin</p><a class="nectar-button" href="'.self::SITE.'/gizlilik/"><span>Katılın</span></a>'))
            .'<style>.x{}</style>'.$extra;
    }

    public function test_page_builder_layout_is_taken_from_the_live_site_and_can_be_renewed(): void
    {
        $live = ['1' => $this->built(), '3' => ''];
        Http::fake(['*/wp-json/wp/v2/pages/*' => function ($request) use (&$live) {
            $html = $live[basename((string) parse_url($request->url(), PHP_URL_PATH))] ?? '';

            return $html === '' ? Http::response('', 404) : Http::response(['content' => ['rendered' => $html, 'protected' => false]]);
        }, '*/program/' => Http::response('<html><body class="page page-id-1"><header><h1>Kurum</h1></header><div id="page-header-wrap"><div id="page-header-bg" style="background-color: #6c0167"><h1>Program Hakkında</h1><span class="subheader">Alt başlık</span></div></div><main>İçerik</main></body></html>'),
            '*.jpg' => Http::response($this->jpeg()), self::SITE.'/*' => Http::response('', 404)]);
        $codes = '[vc_row bg_color="#0b3d2e"][vc_column width="1/3"][vc_column_text]<h3>Kısa kod</h3>[/vc_column_text][/vc_column][vc_column width="2/3"][vc_column_text]<p>Yedek metin</p>[/vc_column_text][/vc_column][/vc_row]';
        $file = (new WordPressFile)->attachment(10, 'salon.jpg')->attachment(11, 'bahce.jpg')
            ->add(1, 'page', 'Program', self::SITE.'/program/', $codes, ['meta' => ['site-post-title' => 'disabled', 'rank_math_seo_score' => '12']])
            ->add(2, 'page', 'Gizlilik', self::SITE.'/gizlilik/', '<p>Düz metin</p>')
            ->add(3, 'page', 'Kapalı', self::SITE.'/kapali/', $codes)
            ->add(5, 'page', 'Ana sayfa taslağı', self::SITE.'/?page_id=5', '<p>x</p>', ['status' => 'draft'])
            ->add(6, 'page', 'Ana sayfa', self::SITE.'/anasayfa/', '<p>Karşılama</p>');
        $this->import($file->xml());

        $page = $this->pageOf(1);
        $blocks = $page->blocks->whereNull('parent_id')->sortBy('position')->values();
        $this->assertSame(['app-richtext', 'app-picture', 'app-columns', 'app-columns'], $blocks->pluck('type')->all());
        $this->assertSame(['custom', '#6c0167'], [$blocks[0]->content['ground'], $blocks[0]->content['ground_color']]);
        $blocks->shift();
        $this->assertSame(['genis', 'custom', '#0b3d2e'], [$blocks[0]->content['width'], $blocks[0]->content['ground'], $blocks[0]->content['ground_color']]);
        $this->assertSame([['3', '9'], false], [$blocks[1]->children->sortBy('position')->map(fn ($row) => $row->content['width'])->values()->all(), $blocks[1]->content['attached']]);
        $this->assertEqualsCanonicalizing(['default', 'dogal'], $blocks[2]->children->first()->medias->pluck('pivot.crop')->all());
        $this->get('/program')->assertOk()->assertSee('<h1 class="sr-only">Program</h1>', false)->assertSee('--ground: #0b3d2e; --ground-ink: #ffffff', false)
            ->assertSeeInOrder(['Program Hakkında', 'Alt başlık', 'alt="Açılış"', 'Kimler için?', 'Gönüllüler', 'href="https://ortak.example.net/"', 'alt="Ortak"', 'Sağdaki metin', 'href="/gizlilik"', 'Katılın'], false)
            ->assertDontSee('rank', false)->assertDontSee('Ek bilgiler')->assertDontSee('.x{}', false);
        // Eski sitede açılamayan sayfa, dosyadaki kısa kodlardan kurulur.
        $this->get('/kapali')->assertOk()->assertSeeInOrder(['--ground: #0b3d2e', '--span: 4', 'Kısa kod', '--span: 8', 'Yedek metin'], false);
        $this->get('/gizlilik')->assertOk()->assertDontSee('class="sr-only">Gizlilik', false);
        $this->get('/')->assertOk()->assertSee('Karşılama');

        // Panelde düzenlenen sayfaya dokunulmaz; ötekiler eski sitedeki hâliyle yeniden kurulur.
        $this->travel(5)->minutes();
        $private = $this->pageOf(2);
        $live = ['1' => $this->built('<p>Sonradan eklenen</p>'), '2' => '<p>Eski sitedeki yeni metin</p>', '6' => '<p>Yeni karşılama</p>'];
        app(PageRepository::class)->update($private->id, ['title' => ['tr' => 'Gizlilik'], 'slug' => ['tr' => 'gizlilik'], 'template' => 'standard', 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => [$this->textBlock(1, 'Panelde yazıldı')]]);
        $this->get(self::SCREEN)->assertOk()->assertSee('Tasarımı yeniden al');

        foreach ([1, 2] as $round) {
            $this->travel(5)->minutes();
            $this->post(self::SCREEN.'/yenile')->assertRedirect(self::SCREEN);
            $this->get(self::SCREEN)->assertOk()->assertSee('Yedek alınıyor');
            $this->finishSteps();
            $this->get(self::SCREEN)->assertOk()->assertSee('Son yenilemede 2 sayfa yenilendi, 3 sayfa olduğu gibi kaldı');
        }

        $this->get('/program')->assertOk()->assertSee('Sonradan eklenen')->assertSee('Kimler için?');
        $this->get('/gizlilik')->assertOk()->assertSee('Panelde yazıldı');
        $this->get('/kapali')->assertOk()->assertSee('Yedek metin');
        $this->get('/')->assertOk()->assertSee('Yeni karşılama');
        $this->assertSame([5, 2], [Page::query()->count(), Media::query()->count()]);
        $this->assertSame([WordPressRecord::DONE, 'Panelde düzenlendiği için tasarımı yenilenmedi.'], [$this->record(2)->status, $this->record(2)->note]);
    }

    /** Elementor, Divi ve Gutenberg'in gerçek çıktısının kısaltılmışı: düzen stil dosyasında, içerik REST'te veya yalnızca sayfada. */
    public static function builders(): array
    {
        $uploads = self::SITE.'/wp-content/uploads';

        return [
            'Elementor bölümleri, renkler ayrı dosyada' => [
                '<div data-elementor-type="wp-page" data-elementor-id="1" class="elementor elementor-1"><section class="elementor-section elementor-element elementor-element-aa1"><div class="elementor-container"><div class="elementor-column elementor-col-33 elementor-element elementor-element-bb1"><div class="elementor-widget-wrap elementor-element-populated"><div class="elementor-widget-container"><h3 class="elementor-heading-title">Sol</h3></div></div></div><div class="elementor-column elementor-col-66 elementor-element elementor-element-bb2"><div class="elementor-widget-wrap elementor-element-populated"><p>Sağ</p><a class="elementor-button" href="/iletisim/"><span>Yazın</span></a></div></div></div></section></div>',
                "<link rel=\"stylesheet\" href=\"$uploads/elementor/css/post-1.css?ver=1\"><link rel=\"stylesheet\" href=\"".self::SITE.'/wp-content/themes/tema/style.css">',
                '.elementor-kit-5{--e-global-color-primary:#123456}.elementor-1 .elementor-element.elementor-element-aa1:not(.elementor-motion-effects-element-type-background){background-color:var( --e-global-color-primary );}.elementor-element-aa1:hover{background-color:#ff0000}@media(max-width:767px){.elementor-element-aa1{background-color:#00ff00}}',
                true,
            ],
            'Elementor kapsayıcıları, REST kapalı' => [
                '<div data-elementor-type="wp-page" data-elementor-id="1" class="elementor elementor-1"><div class="elementor-element elementor-element-aa1 e-flex e-con e-parent"><div class="e-con-inner"><div class="elementor-element elementor-element-bb1 e-con e-child"><h3>Sol</h3></div><div class="elementor-element elementor-element-bb2 e-con e-child"><p>Sağ</p><a class="elementor-button" href="/iletisim/">Yazın</a></div></div></div></div>',
                "<link rel=\"stylesheet\" href=\"$uploads/elementor/css/post-1.css\">",
                '.elementor-1 .elementor-element.elementor-element-aa1{background-color:#123456FF;}@media(min-width:768px){.elementor-1 .elementor-element.elementor-element-bb1{--width:33.3%;}.elementor-1 .elementor-element.elementor-element-bb2{--width:66.6%;}}',
                false,
            ],
            'Divi, degrade zemin ertelenen dosyada' => [
                '<div class="et_pb_section et_pb_section_0 et_pb_with_background et_section_regular"><div class="et_pb_row et_pb_row_0"><div class="et_pb_column et_pb_column_1_3 et_pb_column_0"><div class="et_pb_module et_pb_text"><div class="et_pb_text_inner"><h3>Sol</h3></div></div></div><div class="et_pb_column et_pb_column_2_3 et_pb_column_1 et-last-child"><div class="et_pb_module et_pb_text"><div class="et_pb_text_inner"><p>Sağ</p></div></div><div class="et_pb_button_module_wrapper"><a class="et_pb_button" href="/iletisim/">Yazın</a></div></div></div></div>',
                "<link rel=\"preload\" as=\"style\" href=\"/wp-content/et-cache/1/et-core-unified-deferred-1.min.css\" onload=\"this.rel='stylesheet'\">",
                '.et_pb_section_0.et_pb_section{background-color:#ff0000;background-image:linear-gradient(90deg,#123456 0%,#654321 100%)!important}@media only screen and (max-width:980px){.et_pb_section_0.et_pb_section{background-color:#00ff00!important}}',
                true,
            ],
            'Gutenberg, renk temanın adıyla' => [
                '<div class="wp-block-group alignfull has-koyu-background-color has-background"><div class="wp-block-columns"><div class="wp-block-column" style="flex-basis:33.33%"><h3>Sol</h3></div><div class="wp-block-column" style="flex-basis:66.66%"><p>Sağ</p><div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/iletisim/">Yazın</a></div></div></div></div></div>',
                '<style>:root{--wp--preset--color--koyu: #123456}.has-koyu-background-color{background-color: var(--wp--preset--color--koyu) !important;}</style>',
                '',
                true,
            ],
        ];
    }

    #[DataProvider('builders')]
    public function test_layout_survives_whichever_page_builder_the_old_site_used(string $html, string $head, string $css, bool $rest): void
    {
        Http::fake([
            '*/wp-json/*' => $rest ? Http::response(['content' => ['rendered' => $html, 'protected' => false]]) : Http::response(['code' => 'rest_disabled'], 401),
            '*.css*' => Http::response($css),
            '*/program/' => Http::response("<html><head>$head</head><body class=\"page page-id-1\"><header><nav>Eski menü</nav></header><div id=\"et-boc\"><main><div class=\"entry-content\">$html</div></main></div><footer>Eski altlık</footer></body></html>"),
        ]);
        $file = str_contains($html, 'wp-block-group') ? "<!-- wp:group -->$html<p>Dosyadaki eksik hâl</p><!-- /wp:group -->" : '[vc_row][vc_column][vc_column_text]<p>Dosyadaki eksik hâl</p>[/vc_column_text][/vc_column][/vc_row]';
        $this->import((new WordPressFile)->add(1, 'page', 'Program', self::SITE.'/program/', $file)->add(2, 'page', 'İletişim', self::SITE.'/iletisim/', '<p>x</p>')->xml());

        $this->get('/program')->assertOk()->assertSeeInOrder(['--ground: #123456; --ground-ink: #ffffff', '--span: 4', 'Sol', '--span: 8', 'Sağ', 'href="/iletisim"', 'Yazın'], false)
            ->assertDontSee('Dosyadaki eksik')->assertDontSee('Eski menü')->assertDontSee('Eski altlık');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/themes/'));
    }

    public function test_a_cover_that_opens_the_text_is_shown_once(): void
    {
        Http::fake(['*.jpg' => Http::response($this->jpeg()), self::SITE.'/*' => Http::response('', 404)]);
        $picture = fn (int $id, string $file, string $caption = '') => "<figure class=\"wp-block-image\"><img class=\"wp-image-$id\" src=\"".self::SITE."/wp-content/uploads/2024/03/$file\" alt=\"\">".($caption === '' ? '' : "<figcaption>$caption</figcaption>").'</figure>';
        $this->import((new WordPressFile)->attachment(10, 'salon.jpg')->attachment(11, 'bahce.jpg')
            ->add(1, 'post', 'Salon', self::SITE.'/salon/', '<p>Giriş</p>'.$picture(10, 'salon.jpg').'<p>Devam</p>'.$picture(11, 'bahce.jpg'), ['meta' => ['_thumbnail_id' => 10]])
            ->add(2, 'post', 'Alt yazılı', self::SITE.'/alt-yazili/', '<p>Giriş</p>'.$picture(10, 'salon.jpg', 'Salonun yeni hâli').'<p>Devam</p>', ['meta' => ['_thumbnail_id' => 10]])
            ->add(3, 'page', 'Sayfa', self::SITE.'/sayfa/', '<p>Giriş</p>'.$picture(10, 'salon.jpg').'<p>Devam</p>', ['meta' => ['_thumbnail_id' => 10]])->xml());

        $types = fn (string $source) => WordPressRecord::query()->where('source', $source)->sole()->target()->blocks()->whereNull('parent_id')->orderBy('position')->pluck('type')->all();
        $this->assertSame(['app-richtext', 'app-richtext', 'app-picture'], $types('wp:1'));
        $this->assertSame(['app-richtext', 'app-picture', 'app-richtext'], $types('wp:2'));
        $this->assertSame(['app-richtext', 'app-picture', 'app-richtext'], $types('wp:3'));
    }

    public function test_an_old_address_that_opens_another_page_is_not_imported(): void
    {
        Http::fake(['*/wp-json/*' => Http::response('', 404), '*/program/' => Http::response('<body class="home page-id-99"><div class="entry-content"><p>Bambaşka sayfa</p></div></body>')]);
        $this->import((new WordPressFile)->add(1, 'page', 'Program', self::SITE.'/program/', '[vc_row][vc_column][vc_column_text]<p>Dosyadaki metin</p>[/vc_column_text][/vc_column][/vc_row]')->xml());

        $this->get('/program')->assertOk()->assertSee('Dosyadaki metin')->assertDontSee('Bambaşka');
    }

    public function test_translated_posts_become_languages_of_one_page_and_menus_merge(): void
    {
        Http::fake();
        $group = fn (string $locale) => ['terms' => [['language', $locale, $locale], ['post_translations', 'pll_65', 'pll_65']]];
        $menu = fn (string $slug, int $id, int $page) => fn (WordPressFile $file) => $file->menuItem($id, $slug, '', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => $page]);
        $file = (new WordPressFile)
            ->add(2, 'page', 'About us', self::SITE.'/en/about-us/', '<p>English text</p><blockquote><p>Only here</p></blockquote>', $group('en'))
            ->add(4, 'post', 'Only English', self::SITE.'/en/only-english/', '<p>News</p>', ['terms' => [['language', 'en', 'en'], ['category', 'stories', 'Stories']]])
            ->add(1, 'page', 'Hakkımızda', self::SITE.'/hakkimizda/', '<p>Türkçe metin</p>', $group('tr'))
            ->add(3, 'page', 'Über uns', self::SITE.'/de/ueber-uns/', '<p>Deutscher Text</p>', $group('de'));
        $menu('ust-tr', 70, 1)($file);
        $menu('ust-en', 71, 2)($file);
        $this->import($file->xml());

        $this->assertSame(1, Page::query()->count());
        $page = Page::query()->firstOrFail();
        $this->assertSame(['Hakkımızda', 'About us'], [$page->translate('tr')->title, $page->translate('en')->title]);
        $this->get('/hakkimizda')->assertOk()->assertSee('Türkçe metin')->assertDontSee('Only here');
        $this->get('/en/about-us')->assertOk()->assertSee('English text')->assertSee('Only here');
        $this->assertSame([WordPressRecord::SKIPPED, 'Bu dil aktarılmıyor.'], [$this->record(3)->status, $this->record(3)->note]);
        $rows = app(Settings::class)->live('menuler')['header'];
        $this->assertCount(1, $rows);
        $this->assertEquals(['tr' => 'Hakkımızda', 'en' => 'About us'], array_filter($rows[0]['label']));

        // Türkçe adı hiç olmayan kategori eldeki adla gelir; tema ayarları bozulmaz.
        $this->assertEquals(['tr' => 'Stories', 'en' => 'Stories'], collect(app(Settings::class)->live('icerik')['categories'])->firstWhere('slug', 'stories')['name']);
        $design = new SiteDesign(app(DesignRegistry::class), categories: [['key' => 'eski', 'label' => ['en' => 'Blog']]]);
        $this->assertSame([[], 'Blog'], [$design->errors(), $design->category('eski', 'tr')['label']]);
    }

    public function test_a_link_only_one_language_has_stays_under_its_own_heading(): void
    {
        Http::fake();
        $group = fn (string $locale, string $name) => ['terms' => [['language', $locale, $locale], ['post_translations', $name, $name]]];
        $page = fn (int $id) => ['_menu_item_type' => 'post_type', '_menu_item_object_id' => $id];
        $this->import((new WordPressFile)
            ->add(1, 'page', 'Hakkımızda', self::SITE.'/hakkimizda/', '<p>Metin</p>', $group('tr', 'pll_1'))->add(2, 'page', 'About', self::SITE.'/en/about/', '<p>Text</p>', $group('en', 'pll_1'))
            ->add(3, 'page', 'Ekip', self::SITE.'/ekip/', '<p>Metin</p>', $group('tr', 'pll_2'))->add(4, 'page', 'Team', self::SITE.'/en/team/', '<p>Text</p>', $group('en', 'pll_2'))
            ->add(5, 'page', 'İletişim', self::SITE.'/iletisim/', '<p>Metin</p>', $group('tr', 'pll_3'))->add(6, 'page', 'Contact', self::SITE.'/en/contact/', '<p>Text</p>', $group('en', 'pll_3'))
            ->menuItem(70, 'ust-tr', '', 1, $page(1))->menuItem(71, 'ust-tr', '', 2, $page(3), parent: 70)->menuItem(72, 'ust-tr', '', 3, $page(5))
            ->menuItem(80, 'ust-en', '', 1, $page(2))->menuItem(81, 'ust-en', '', 2, $page(4), parent: 80)
            ->menuItem(82, 'ust-en', 'Annual report', 3, ['_menu_item_url' => 'https://example.org/report'], parent: 80)->menuItem(83, 'ust-en', '', 4, $page(6))->xml());

        $rows = (app(Settings::class)->draft('menuler') ?? app(Settings::class)->live('menuler'))['header'];
        $this->assertSame([['About', '0'], ['Team', '1'], ['Annual report', '1'], ['Contact', '0']], array_map(fn (array $row) => [$row['label']['en'], $row['level']], $rows));
    }

    public function test_language_switch_of_the_old_theme_does_not_enter_the_menu(): void
    {
        Http::fake();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $this->import((new WordPressFile)->add(1, 'page', 'Hakkımızda', self::SITE.'/hakkimizda/', '<p>Metin</p>')
            ->menuItem(70, 'ust', '', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 1])
            ->menuItem(71, 'ust', 'Başlangıç', 2, ['_menu_item_type' => 'custom', '_menu_item_url' => self::SITE.'/'])
            ->menuItem(72, 'ust', 'English', 3, ['_menu_item_type' => 'custom', '_menu_item_url' => self::SITE.'/'])->xml());

        $settings = app(Settings::class);
        $rows = ($settings->draft('menuler') ?? $settings->live('menuler'))['header'];
        $this->assertSame(['Hakkımızda', 'Başlangıç'], array_map(fn (array $row) => $row['label']['tr'], $rows));
    }

    public function test_deep_menu_keeps_its_meaning_and_the_old_menu_is_not_suggested(): void
    {
        Http::fake();
        $file = (new WordPressFile)->add(1, 'page', 'Programlar', self::SITE.'/programlar/', '<p>Metin</p>')
            ->add(2, 'page', 'Kamp 2025', self::SITE.'/kamp-2025/', '<p>Metin</p>')->add(3, 'page', 'Kamp 2024', self::SITE.'/kamp-2024/', '<p>Metin</p>')
            ->menuItem(60, 'menu', 'Eski', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 1])
            ->menuItem(70, 'menu-2', 'Programlar', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 1])
            ->menuItem(71, 'menu-2', 'Yaz kampı', 2, ['_menu_item_url' => '#'], parent: 70)
            ->menuItem(72, 'menu-2', '2025', 3, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 2], parent: 71)
            ->menuItem(73, 'menu-2', '2024', 4, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 3], parent: 71);
        $this->import($file->xml());

        $this->assertSame(['menu' => null, 'menu-2' => 'header'], array_map(fn (?string $place) => $place ?: null, WordPressImport::query()->latest('id')->first()->option('menuler')));
        $rows = app(Settings::class)->live('menuler');
        $this->assertSame([['Programlar', '0', false], ['Yaz kampı', '1', true], ['2025', '2', false], ['2024', '2', false]],
            array_map(fn (array $row) => [$row['label']['tr'], $row['level'], blank($row['page']) && blank($row['url'])], $rows['header']));

        // Alt menü düz listedir: yıl tek başına anlamsız kalır, adresi olmayan başlık da gösterilemez.
        $this->import($file->menuItem(80, 'footer', 'Yaz kampı', 1, ['_menu_item_url' => '#'])
            ->menuItem(81, 'footer', '2025', 2, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 2], parent: 80)->xml(), ['menuler' => ['footer' => 'footer']]);
        $footer = (app(Settings::class)->draft('menuler') ?? app(Settings::class)->live('menuler'))['footer'];
        $this->assertSame(['Yaz kampı 2025'], array_map(fn (array $row) => $row['label']['tr'], $footer));
    }

    private function portfolio(): WordPressFile
    {
        $acf = fn (array $values) => $values + collect($values)->mapWithKeys(fn ($value, string $name) => ["_$name" => 'field_'.substr(md5($name), 0, 13)])->all();

        return (new WordPressFile)
            ->attachment(10, 'salon.jpg')->attachment(11, 'bahce.jpg')
            ->add(70, 'portfolio', 'Liman projesi', self::SITE.'/portfolio/liman-projesi/', '<p>Rıhtım yenilendi.</p>', ['terms' => [['portfolio_category', 'mimari', 'Mimari'], ['portfolio_tag', 'deniz', 'Deniz']],
                'meta' => ['_thumbnail_id' => 10] + $acf(['musteri' => 'Mavi Liman', 'teslim_tarihi' => '20240305', 'alan' => '1250', 'plan' => '11', 'fotograflar' => 'a:2:{i:0;s:2:"10";i:1;s:2:"11";}', 'hizmetler' => 'a:2:{i:0;s:5:"Cizim";i:1;s:7:"Denetim";}', 'satirlar_0_ad' => 'O:8:"stdClass":0:{}'])])
            ->add(71, 'portfolio', 'Köprü', self::SITE.'/portfolio/kopru/', '<p>Çelik köprü, <a href="'.self::SITE.'/portfolio/liman-projesi/">liman</a>.</p>', ['terms' => [['portfolio_category', 'altyapi', 'Altyapı']], 'meta' => $acf(['musteri' => 'Karayolu'])])
            ->menuItem(60, 'ana-menu', 'Projeler', 1, ['_menu_item_type' => 'post_type_archive', '_menu_item_object' => 'portfolio'])
            ->menuItem(61, 'ana-menu', 'Köprü', 2, ['_menu_item_type' => 'post_type', '_menu_item_object' => 'portfolio', '_menu_item_object_id' => 71]);
    }

    public function test_custom_post_types_become_content_types_with_fields_and_categories(): void
    {
        $this->fakeMedia();
        $this->import($this->portfolio()->xml(), ['alanlar' => '1']);

        $type = Type::query()->sole();
        $this->assertSame(['Portfolyo', 'portfolio', 'Proje'], [$type->title, $type->baseIn('tr'), $type->entryName()]);
        $this->assertSame(['Musteri' => 'metin', 'Teslim tarihi' => 'tarih', 'Alan' => 'sayi', 'Plan' => 'gorsel', 'Fotograflar' => 'galeri', 'Hizmetler' => 'coklu'],
            collect($type->definition()->fields)->mapWithKeys(fn ($field) => [$field->label('tr') => $field->type->value])->all());
        $this->assertSame(['altyapi', 'mimari'], Term::query()->get()->map->key('tr')->sort()->values()->all());
        $this->assertSame(0, Page::query()->count());

        $this->get('/portfolio')->assertOk()->assertSee('Liman projesi')->assertSee('Mimari');
        $this->get('/portfolio?kategori=altyapi')->assertOk()->assertSee('Köprü')->assertDontSee('Liman projesi');
        $this->get('/portfolio/liman-projesi')->assertOk()->assertSee('Mavi Liman')->assertSee('5 Mart 2024')->assertDontSee('03:00')->assertSee('1.250')->assertSee('Cizim')->assertSee('Rıhtım yenilendi.')->assertDontSee('stdClass');
        $this->get('/portfolio/kopru')->assertOk()->assertSee('href="/portfolio/liman-projesi"', false);
        $this->get('/portfolio_category/mimari')->assertRedirect('/portfolio');
        $entry = Entry::query()->findOrFail($this->record(70)->target_id);
        $this->assertSame(['cover' => 1, 'gorsel_4' => 1, 'gorsel_5' => 2], $entry->medias->countBy('pivot.role')->sortKeys()->all());
        $menu = app(Settings::class)->live('menuler')['header'];
        $this->assertSame([['Projeler', "t$type->id"], ['Köprü', '']], array_map(fn (array $row) => [$row['label']['tr'], (string) $row['page']], $menu));
        $this->assertStringEndsWith('/portfolio/kopru', $menu[1]['url']);
        $this->get(self::SCREEN)->assertOk()->assertSee('kendi içerik türünde');

        // Aynı dosya yeniden yüklenince ikinci tür açılmaz, kayıtlar çoğalmaz.
        $this->import($this->portfolio()->xml());
        $this->assertSame([1, 2, 2], [Type::query()->count(), Entry::query()->count(), Term::query()->count()]);
    }

    public function test_records_imported_as_pages_can_be_moved_into_a_content_type(): void
    {
        $this->fakeMedia();
        $this->import($this->portfolio()->xml(), ['turler' => ['portfolio' => 'page'], 'menuler' => []]);
        $this->assertSame([2, 0], [Page::query()->count(), Type::query()->count()]);
        $this->get('/portfolio/kopru')->assertRedirect('/kopru');
        $page = $this->pageOf(70);
        $bridge = $this->pageOf(71);
        $home = app(PageRepository::class)->create(['title' => ['tr' => 'Ayrı sayfa'], 'template' => 'standard', 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]]]);

        // Öneri, var olanı değiştirmez.
        $this->upload($this->portfolio()->xml());
        $this->post(self::SCREEN.'/oku');
        $this->finishSteps();
        $this->get(self::SCREEN)->assertOk()->assertSee('2 kaydı daha önce sayfa olarak aktardınız');
        $this->assertSame('page', $this->choices()['turler']['portfolio']);
        $this->delete(self::SCREEN)->assertRedirect();
        $this->assertSame(3, Page::query()->count());

        $this->import($this->portfolio()->xml(), ['turler' => ['portfolio' => 'yeni'], 'menuler' => []]);
        $this->assertSame([$home->id], Page::query()->pluck('id')->all());
        $this->assertTrue($page->fresh()->trashed());
        $entry = Entry::query()->findOrFail($this->record(70)->target_id);
        $this->assertSame(['mimari'], $entry->categories()->map->key('tr')->all());
        $this->assertSame('2024-03-05 09:30:00', $entry->publish_start_date->format('Y-m-d H:i:s'));
        $this->assertSame(1, $entry->medias->count());
        $this->get('/portfolio/liman-projesi')->assertOk()->assertSee('Rıhtım yenilendi.');
        $this->get('/liman-projesi')->assertRedirect('/portfolio/liman-projesi')->assertStatus(301);
        $this->get('/portfolio/kopru')->assertOk();
        $this->get(self::SCREEN)->assertSee('2 kayıt sayfalardan içerik türüne taşındı');
        $this->assertTrue($bridge->fresh()->trashed());
    }

    public function test_the_language_part_of_an_old_address_is_not_taken_for_the_type(): void
    {
        $this->fakeMedia();
        $file = fn () => (new WordPressFile)
            ->add(5, 'page', 'Girişimler', self::SITE.'/language/tr/girisimler/', '<p>Liste</p>', ['terms' => [['language', 'tr', 'Türkçe']]])
            ->add(70, 'portfolio', 'Liman', self::SITE.'/language/tr/girisimler/liman/', '<p>Rıhtım</p>', ['terms' => [['language', 'tr', 'Türkçe'], ['project-type', 'gida', 'Gıda']]])
            // Dil eklentisi kaydı yazmamışsa dil adresten bulunur.
            ->add(71, 'portfolio', 'Köprü', self::SITE.'/language/tr/girisimler/kopru/', '<p>Çelik</p>');
        $this->import($file()->xml(), ['turler' => ['page' => 'page', 'portfolio' => 'page']]);
        $this->assertSame(3, Page::query()->count());
        $this->import($file()->xml(), ['turler' => ['page' => 'page', 'portfolio' => 'yeni']]);

        $type = Type::query()->sole();
        $this->assertSame(['girisimler', ['gida'], 2], [$type->baseIn('tr'), Term::query()->get()->map->key('tr')->all(), Entry::query()->count()]);
        $this->assertSame('tr', $this->record(71)->locale);
        $this->get('/girisimler')->assertOk()->assertSee('Liste');
        $this->get('/girisimler/liman')->assertOk()->assertSee('Rıhtım');
        $this->get('/liman')->assertRedirect('/girisimler/liman');
        $this->get('/language/tr/girisimler/liman')->assertRedirect('/girisimler/liman');
        $this->get('/language/tr/project-type/gida')->assertRedirect('/girisimler');
    }

    public function test_a_page_used_in_a_menu_is_not_moved(): void
    {
        $this->fakeMedia();
        $this->import($this->portfolio()->xml(), ['turler' => ['portfolio' => 'page']]);
        $this->import($this->portfolio()->xml(), ['turler' => ['portfolio' => 'yeni']]);

        $this->assertSame([1, 1], [Page::query()->count(), Entry::query()->count()]);
        $this->assertStringContainsString('Menüde kullanıldığı için', $this->record(71)->note);
        $this->get('/kopru')->assertOk();
    }

    public function test_importing_again_adds_only_what_is_new(): void
    {
        $this->fakeMedia();
        $file = (new WordPressFile)->attachment(10, 'salon.jpg')->add(1, 'page', 'Bir', self::SITE.'/bir/', '<p>Bir</p>')->add(2, 'page', 'İki', self::SITE.'/iki/', '<p>İki</p>');
        $this->import($file->xml());
        $page = $this->pageOf(1);
        $page->translate('tr')->update(['title' => 'Panelde değişti']);
        $this->pageOf(2)->forceDelete();

        $this->import($file->add(3, 'post', 'Üç', self::SITE.'/uc/', 'Üç')->xml());
        $this->assertSame('Panelde değişti', $page->refresh()->translate('tr')->title);
        $this->assertSame([2, 1, 1], [Page::query()->count(), Article::query()->count(), Media::query()->count()]);
    }

    public function test_it_can_import_everything_as_drafts_without_touching_existing_content(): void
    {
        Http::fake();
        $home = $this->page('Benim ana sayfam', 'benim', ['template' => 'home']);
        $this->publishSettings('menuler', ['header' => [['page' => (string) $home->id]]]);
        $file = (new WordPressFile)->add(1, 'page', 'Eski ana sayfa', self::SITE.'/', '<p>Eski</p>', ['slug' => 'eski-ana'])
            ->add(2, 'portfolio', 'Proje', self::SITE.'/portfolio/proje/', '<p>Proje</p>', ['meta' => ['yuklenici' => 'Örnek Yapı', '_yuklenici' => 'field_65f0c1a2b3c4d', 'site-sidebar-layout' => 'no-sidebar', 'rank_math_seo_score' => '12']])
            ->menuItem(70, 'ana', 'Proje', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 2]);
        $this->import($file->xml(), ['yayin' => 'taslak', 'alanlar' => '1', 'turler' => ['page' => 'page', 'portfolio' => 'announcement']]);

        $this->assertSame(['home', 'standard'], [$home->refresh()->template, $this->pageOf(1)->template]);
        $this->assertSame([0, 0], [Page::query()->whereKeyNot($home->id)->where('published', true)->count(), Article::query()->where('published', true)->count()]);
        $article = Article::query()->firstOrFail();
        $this->assertSame('announcement', $article->type);
        // Eklenti ayarları sayfaya dökülmez; aktarılmayan özel alan raporda adıyla durur.
        $this->assertSame(['app-richtext'], $article->blocks->pluck('type')->all());
        $this->assertSame('Özel alanları aktarılmadı: yuklenici', $this->record(2)->note);
        // Taslak aktarımda menü de taslaktır; yayındaki menü değişmez.
        $this->assertSame((string) $home->id, app(Settings::class)->live('menuler')['header'][0]['page']);
        $this->assertSame('Proje', app(Settings::class)->draft('menuler')['header'][0]['label']['tr']);
        $this->get('/')->assertOk()->assertSee('Benim ana sayfam');
    }

    public function test_imported_menu_replaces_the_sample_links_and_comes_with_a_second_upload(): void
    {
        Http::fake();
        $home = $this->page('Ana sayfa', 'ana', ['template' => 'home']);
        $this->publishSettings('menuler', ['header' => [['page' => (string) $home->id]], 'footer' => [['page' => (string) $home->id]]]);
        $file = (new WordPressFile)->add(1, 'page', 'Hakkımızda', self::SITE.'/hakkimizda/', '<p>Biz</p>')
            ->menuItem(70, 'ana', 'Biz kimiz', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 1])
            ->menuItem(71, 'footer', 'Hedefsiz', 1, ['_menu_item_type' => 'post_type', '_menu_item_object_id' => 999]);
        $this->import($file->xml());
        $live = fn () => app(Settings::class)->live('menuler');
        $this->assertSame(['Biz kimiz'], array_column(array_column($live()['header'], 'label'), 'tr'));
        // Bağlantısı bulunamayan menü var olanı boşaltmaz.
        $this->assertSame((string) $home->id, $live()['footer'][0]['page']);
        $this->get('/')->assertOk()->assertSee('Biz kimiz');
        $this->get(self::SCREEN)->assertOk()->assertDontSee('Menüler aktarılmadı.');

        // Aynı dosya yeniden yüklenince düzenlenmiş menü kendiliğinden ezilmez; yönetici isterse yeniden seçer.
        $this->publishSettings('menuler', ['header' => [['page' => (string) $home->id]]]);
        $this->import($file->xml());
        $this->assertSame((string) $home->id, $live()['header'][0]['page']);

        // Eski sürümün atladığı menü: rapor ne yapılacağını söyler, yeniden yüklemek yalnızca menüyü getirir.
        WordPressImport::query()->update(['info' => ['sayac' => []], 'options' => ['menuler' => ['ana' => 'header']]]);
        WordPressRecord::query()->where('type', 'nav_menu_item')->update(['status' => WordPressRecord::SKIPPED]);
        $this->get(self::SCREEN)->assertOk()->assertSee('Menüler aktarılmadı. Aynı XML dosyasını yeniden yükleyip');
        $this->import($file->xml());
        $this->assertSame(['Biz kimiz'], array_column(array_column($live()['header'], 'label'), 'tr'));
        $this->assertSame(2, Page::query()->count());
    }

    /** Aktarılan her kaydı yönetici panelde açıp olduğu gibi kaydedebilmelidir. */
    public function test_imported_content_obeys_the_panel_limits(): void
    {
        $this->fakeMedia();
        $long = str_repeat('Uzun başlık ', 40);
        $file = (new WordPressFile)
            ->add(1, 'page', $long, self::SITE.'/admin/', '<p>'.str_repeat('Çok uzun metin. ', 9000).'</p>', ['slug' => 'admin', 'excerpt' => $long, 'meta' => ['_yoast_wpseo_title' => $long, '_yoast_wpseo_metadesc' => $long]])
            ->add(2, 'post', '', self::SITE.'/?p=2', "<table><tr><td>Tek hücre</td></tr></table>\n\n<ul><li>Madde</li></ul>", ['slug' => '']);
        $this->import($file->xml());
        $this->assertSame(0, WordPressRecord::query()->where('status', WordPressRecord::FAILED)->count());
        $page = $this->pageOf(1);
        $article = Article::query()->firstOrFail();
        $this->assertSame('admin-sayfasi', $page->getSlug('tr'));
        $this->assertSame('Başlıksız 2', $article->title);
        $text = implode('', $page->blocks->map(fn ($block) => $block->content['text']['tr'])->all());
        $this->assertSame(9000, substr_count($text, 'Çok uzun metin.'));

        foreach ([[PageRequest::class, $page], [ArticleRequest::class, $article]] as [$class, $item]) {
            $request = $class::create('/', 'PUT', ['languages' => [['value' => 'tr', 'published' => true]]] + $item->only('template', 'category', 'author_name')
                + collect(['title', 'summary', 'seo_title', 'seo_description'])->mapWithKeys(fn (string $name) => [$name => ['tr' => $item->$name]])->all() + ['slug' => ['tr' => $item->getSlug('tr')]]);
            $request->setRouteResolver(fn () => null);
            $rules = array_diff_key($request->rulesForUpdate(), ['template' => 1, 'blocks' => 1]);
            $this->assertSame([], validator($request->all(), $rules)->errors()->all());
        }
    }

    public function test_a_closed_old_site_does_not_stop_the_import_and_a_zip_replaces_it(): void
    {
        $tried = 0;
        Http::fake(function () use (&$tried) {
            $tried++;
            throw new ConnectionException('kapalı');
        });
        $file = new WordPressFile;

        foreach (range(1, 12) as $id) {
            $file->attachment($id, $id === 12 ? 'çalışma-12.jpg' : "foto-$id.jpg");
        }

        $file->add(20, 'page', 'Sayfa', self::SITE.'/sayfa/', '<p>Metin</p><img src="'.self::SITE.'/wp-content/uploads/2024/03/foto-1.jpg" alt="Birinci">');
        $this->import($file->xml());
        $this->assertSame(8, $tried);
        $this->assertSame(12, WordPressRecord::query()->where(['type' => 'attachment', 'status' => WordPressRecord::FAILED])->where('source', 'like', 'wp:%')->count());
        $this->get('/sayfa')->assertOk()->assertSee('Birinci');

        // Site kapalı sayıldıktan sonra sıra gelen dosya da arşivden alınır.
        $zip = new ZipArchive;
        $zip->open($path = $this->root.'/uploads.zip', ZipArchive::CREATE);
        $zip->addFromString('uploads/2024/03/foto-1.jpg', $this->jpeg());
        $zip->addFromString('uploads/2024/03/çalışma-12.jpg', $this->jpeg());
        $zip->close();
        $this->post(self::SCREEN.'/dosya', ['dosya' => new UploadedFile($path, 'uploads.zip', test: true)])->assertSessionHasNoErrors();
        $this->import($file->xml());
        $this->assertSame(['foto-1.jpg', 'calisma-12.jpg'], Media::query()->orderBy('id')->pluck('filename')->all());
    }

    public function test_downloads_never_reach_the_inside_network(): void
    {
        $this->addresses = ['ic.example.org' => ['10.0.0.5'], 'karisik.example.org' => ['93.184.216.34', '127.0.0.1']];
        Http::fake([
            'https://eski.example.org/git.jpg' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/gizli.jpg']),
            '*' => Http::response($this->jpeg()),
        ]);
        $this->addresses['169.254.169.254'] = ['169.254.169.254'];
        $images = ['https://ic.example.org/a.jpg', 'https://karisik.example.org/b.jpg', 'https://eski.example.org/git.jpg', 'https://eski.example.org:8080/c.jpg', 'ftp://eski.example.org/d.jpg', 'https://kisi:parola@eski.example.org/e.jpg'];
        $this->import((new WordPressFile)->add(1, 'page', 'Sayfa', self::SITE.'/sayfa/', implode('', array_map(fn (string $url) => "<p>x</p><img src=\"$url\">", $images)))->xml());

        Http::assertSentCount(1);
        $this->assertSame(0, Media::query()->count());
    }

    public function test_turkish_letters_in_domains_and_file_names_are_encoded(): void
    {
        $this->addresses = ['xn--rnek-4qa.example.org' => ['93.184.216.34'], 'örnek.example.org' => ['10.0.0.1']];
        Http::fake(['*' => Http::response($this->jpeg())]);
        $this->import((new WordPressFile('https://örnek.example.org'))->attachment(1, 'çalışma.jpg')->xml());
        Http::assertSent(fn ($request) => $request->url() === 'https://xn--rnek-4qa.example.org/wp-content/uploads/2024/03/%C3%A7al%C4%B1%C5%9Fma.jpg');
        $this->assertSame(['calisma.jpg'], Media::query()->pluck('filename')->all());
    }

    public function test_a_disguised_file_is_not_stored(): void
    {
        Http::fake(['*' => Http::response('<?php echo 1;')]);
        $this->import((new WordPressFile)->attachment(1, 'kabuk.jpg')->attachment(2, 'kabuk.pdf')->attachment(3, 'kabuk.php.jpg')->attachment(4, 'kabuk.php')->xml());
        $this->assertSame([0, 0, 4], [Media::query()->count(), LibraryFile::query()->count(), WordPressRecord::query()->where('status', WordPressRecord::FAILED)->count()]);
        $this->assertSame([], Storage::disk(config('twill.media_library.disk'))->allFiles());
    }

    #[DataProvider('brokenFiles')]
    public function test_a_wrong_or_broken_file_is_refused(string $content): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->upload($content);
        $this->post(self::SCREEN.'/oku')->assertRedirect(self::SCREEN);
        $this->finishSteps();
        $this->assertSame(0, Page::query()->count());
        $this->assertNull(WordPressImport::current());
    }

    public static function brokenFiles(): array
    {
        $xml = (new WordPressFile)->add(1, 'page', 'Bir', WordPressFile::SITE.'/bir/')->xml();

        return [
            'boş' => [''],
            'başka RSS' => ['<rss version="2.0"><channel><title>x</title></channel></rss>'],
            'HTML' => ['<!DOCTYPE html><html><body>404</body></html>'],
            'dış varlık' => [str_replace('<rss ', '<!DOCTYPE rss [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss ', $xml)],
            'yarım' => [substr($xml, 0, -40)],
        ];
    }

    public function test_the_import_continues_in_small_steps_and_only_one_runs_at_a_time(): void
    {
        $this->fakeMedia();
        $this->actingAs($this->admin(), 'twill_users');
        $this->publishSettings('webhook', ['enabled_1' => true, 'url_1' => 'https://dinleyici.example.org/', 'events_1' => array_keys(Event::options()), 'secret_1' => Secrets::store('webhook', 'secret_1', str_repeat('a', 40))]);
        $file = new WordPressFile;
        array_map(fn (int $id) => $file->add($id, 'post', "Yazı $id", self::SITE."/yazi-$id/", '<p>Metin '."\x08".$id.'</p>'), range(1, 30));
        $this->upload($file->xml());
        $this->post(self::SCREEN.'/oku')->assertRedirect(self::SCREEN);
        $this->get(self::SCREEN)->assertOk()->assertSee('Dosya okunuyor')->assertSee('Devam et');
        $importer = app(Importer::class);
        $import = WordPressImport::current();

        // Süresiz adım tek birim iş yapar; sonraki adım kaldığı yerden sürer.
        $importer->step($import, 0);
        $this->assertSame(1, WordPressRecord::query()->count());
        $importer->step($import, 0);
        $this->assertSame(2, WordPressRecord::query()->count());

        app(Files::class)->alone(function () {
            $this->postJson(self::SCREEN.'/adim')->assertOk()->assertJson(['bitti' => false, 'mesgul' => true]);
            $this->assertSame(2, WordPressRecord::query()->count());
        });

        $this->finishSteps();
        $this->get(self::SCREEN)->assertSee('Neyin nereye gideceğini seçin');
        $this->assertSame(0, Article::query()->count());
        $this->post(self::SCREEN.'/basla', $this->choices())->assertSessionHasNoErrors();

        for ($step = 0; $step < 300 && WordPressImport::current(); $step++) {
            $importer->step(WordPressImport::current(), 0);
        }

        $this->assertSame(30, Article::query()->count());
        $this->assertSame(30, WordPressRecord::query()->where('status', WordPressRecord::DONE)->count());
        $this->assertSame(0, WebhookDelivery::query()->where('event', 'not like', 'settings%')->count());
    }

    public function test_a_record_that_kills_the_process_is_given_up(): void
    {
        Http::fake();
        $this->actingAs($this->admin(), 'twill_users');
        $this->upload((new WordPressFile)->add(1, 'page', 'Bir', self::SITE.'/bir/')->add(2, 'page', 'İki', self::SITE.'/iki/')->xml());
        $this->post(self::SCREEN.'/oku');
        $this->finishSteps();
        $this->post(self::SCREEN.'/basla', $this->choices());
        $import = WordPressImport::current();
        $import->forceFill(['phase' => 'icerik', 'info' => ['deneme' => [$this->record(1)->id, 2], 'kategoriler' => []] + $import->info])->save();
        $this->finishSteps();
        $this->assertSame([WordPressRecord::FAILED, WordPressRecord::DONE], [$this->record(1)->status, $this->record(2)->status]);
    }

    public function test_the_import_can_be_given_up(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->upload((new WordPressFile)->add(1, 'page', 'Bir', self::SITE.'/bir/')->xml());
        $this->post(self::SCREEN.'/oku');
        $this->delete(self::SCREEN.'/dosya/eski.xml')->assertSessionHasErrors('dosya');
        $this->finishSteps();
        $this->delete(self::SCREEN)->assertRedirect(self::SCREEN);
        $this->assertSame([0, 0, null], [Page::query()->count(), WordPressRecord::query()->whereNotNull('data')->count(), WordPressImport::current()]);
        $this->assertDirectoryDoesNotExist($this->root.'/aktarim');
    }

    public function test_only_administrators_reach_the_import(): void
    {
        $this->actingAs($this->editor(), 'twill_users');
        $this->get(self::SCREEN)->assertForbidden();

        foreach ([['post', '/dosya'], ['delete', '/dosya/eski.xml'], ['post', '/oku'], ['post', '/basla'], ['post', '/adim'], ['post', '/yenile'], ['delete', '']] as [$method, $path]) {
            $this->$method(self::SCREEN.$path)->assertForbidden();
        }

        $this->get('/admin')->assertDontSee('wordpress-aktarimi');
    }

    public function test_file_names_cannot_leave_the_directory(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        File::put($this->root.'/disarida.xml', 'x');
        $this->assertContains($this->delete(self::SCREEN.'/dosya/'.rawurlencode('../disarida.xml'))->status(), [404, 405]);
        $this->delete(self::SCREEN.'/dosya/.kilit')->assertNotFound();
        $this->assertFileExists($this->root.'/disarida.xml');
        $this->post(self::SCREEN.'/dosya', ['dosya' => UploadedFile::fake()->createWithContent('kabuk.php', 'x')])->assertSessionHasErrors('dosya');
    }

    private function import(string $xml, array $choices = []): WordPressImport
    {
        $this->actingAs($this->boss ??= $this->admin(), 'twill_users');
        $this->upload($xml);
        $this->post(self::SCREEN.'/oku')->assertSessionHasNoErrors();
        $this->finishSteps();
        $this->get(self::SCREEN)->assertOk()->assertSee('Yedek al ve aktarımı başlat');
        $this->post(self::SCREEN.'/basla', $choices + $this->choices())->assertSessionHasNoErrors();
        $import = WordPressImport::current();
        $this->finishSteps();
        $this->assertNull(WordPressImport::current());

        return $import->refresh();
    }

    /** Ekrandaki önerilen seçimler. */
    private function choices(): array
    {
        return array_map(fn (mixed $value) => $value === false ? null : $value, app(Plan::class)->defaults(WordPressImport::current()));
    }

    private function upload(string $xml): void
    {
        $this->post(self::SCREEN.'/dosya', ['dosya' => UploadedFile::fake()->createWithContent('Eski.xml', $xml)])->assertSessionHasNoErrors();
    }

    private function finishSteps(): void
    {
        for ($step = 0; $step < 50; $step++) {
            if ($this->postJson(self::SCREEN.'/adim')->assertOk()->json('bitti')) {
                return;
            }
        }

        $this->fail('Aktarım bitmedi.');
    }

    private function record(int $id): WordPressRecord
    {
        return WordPressRecord::query()->where('source', "wp:$id")->firstOrFail();
    }

    private function pageOf(int $id): Page
    {
        return Page::query()->findOrFail($this->record($id)->target_id);
    }

    private function fakeMedia(): void
    {
        Http::fake(['*/wp-json/*' => Http::response('', 404), self::SITE.'/*/' => Http::response('', 404), '*.pdf' => Http::response("%PDF-1.4\n%âãÏÓ\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"), '*.jpg' => Http::response($this->jpeg())]);
    }

    private function jpeg(): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(1200, 800));

        return (string) ob_get_clean();
    }
}
