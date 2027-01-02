<?php

namespace Tests\Feature;

use A17\Twill\Facades;
use A17\Twill\Models\User;
use A17\Twill\TwillBlocks;
use App\Backup\Backups;
use App\Entries\Starters;
use App\Forms\Condition;
use App\Forms\Templates;
use App\Http\Controllers\Twill\FormController;
use App\Http\Controllers\Twill\TypeController;
use App\Models\Form;
use App\Models\SettingLog;
use App\Models\Type;
use App\Repositories\EntryRepository;
use App\Repositories\TermRepository;
use App\Repositories\TypeRepository;
use App\Settings\Field;
use App\Settings\Publisher;
use App\Settings\Section;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Site\Languages;
use App\WordPress\Plan as WordPressPlan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelin, kurulum ekranının ve API iletilerinin İngilizcesi; içerik dilinden bağımsızlığı. */
class PanelLanguageTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private function english(User $user): User
    {
        $user->language = 'en';
        $user->save();

        return $user;
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        return json_decode(File::get(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return list<string> kaynak kodda __() ile yazılmış metinler */
    private function literals(string $code): array
    {
        $finder = new NodeFinder;
        $calls = $finder->find((new ParserFactory)->createForHostVersion()->parse($code), fn (Node $node) => $node instanceof FuncCall
            && $node->name instanceof Node\Name && (string) $node->name === '__' && isset($node->args[0]));

        return collect($calls)->flatMap(fn (FuncCall $call) => $finder->findInstanceOf([$call->args[0]], String_::class))
            ->map(fn (String_ $string) => $string->value)->reject(fn (string $text) => $text === '' || preg_match('/^(site|kurulum|validation|twill)[.:]/', $text))->values()->all();
    }

    /** Ayar alanlarının ve seçeneklerinin metinleri, çeviri işlevinden geçmeden önceki hâliyle. */
    private function fieldTexts(Field $field): array
    {
        $read = fn (string $name) => (new \ReflectionProperty(Field::class, $name))->getRawValue($field);
        $options = $read('options');
        $texts = [$read('text'), $read('note'), $read('placeholder'), $read('trigger')];
        $fixed = is_array($options) ? array_values($options) : [];

        return [...array_filter([...$texts, ...$fixed]), ...collect($field->fields)->flatMap($this->fieldTexts(...))];
    }

    public function test_every_panel_text_has_an_english_version(): void
    {
        $english = $this->texts();
        $code = collect([app_path(), base_path('bootstrap/app.php')])->flatMap(fn (string $path) => is_dir($path) ? File::allFiles($path) : [$path])
            ->flatMap(fn ($file) => $this->literals(File::get((string) $file)));
        $views = collect(['panel', 'library', 'kurulum'])->flatMap(fn (string $folder) => File::allFiles(resource_path("views/$folder")))
            ->flatMap(fn ($file) => $this->literals(Blade::compileString(File::get((string) $file))));
        $designs = collect(config('designs.items'))->flatMap(fn (array $design) => array_values(array_intersect_key($design, array_flip(['name', 'description', 'empty', 'content']))));
        $settings = collect(app(SectionRegistry::class)->all())->flatMap(fn (Section $section) => [
            ...array_keys((new \ReflectionMethod($section, 'groups'))->invoke($section)), ...collect($section->fields())->flatMap($this->fieldTexts(...)),
        ]);
        $form = collect(FormController::groups())->flatMap(fn (array $fields, string $title) => [$title, ...collect($fields)->flatMap($this->fieldTexts(...))])
            ->merge(collect(FormController::questionFields())->flatMap($this->fieldTexts(...)))->merge(Templates::NAMES)->merge(Condition::RULES)
            ->merge(collect(TypeController::groups())->flatMap(fn (array $fields, string $title) => [$title, ...collect($fields)->flatMap($this->fieldTexts(...))]))
            ->merge(collect(TypeController::fieldFields())->flatMap($this->fieldTexts(...)))->merge(Starters::NAMES)->merge(Type::SORTS)->merge(Type::LAYOUTS)->merge(WordPressPlan::TARGETS)
            ->merge(Backups::REASONS)->merge(SettingLog::ACTIONS);

        // Kendiliğinden İngilizce olan ve çevrilmeyen adlar.
        $names = ['Amazon SES', 'STARTTLS (587)', 'SSL/TLS (465)', 'https://www.google.com/maps/embed?pb='];
        $turkish = fn (string $text) => ! isset($english[$text]) && ! in_array($text, $english, true) && ! in_array($text, $names, true)
            && ! in_array($text, Languages::available(), true) && preg_match('/\pL{3}/u', $text) && ! preg_match('/^[\w.@:\/+-]+$/', $text);
        $missing = $code->merge($views)->merge($designs)->merge($settings)->merge($form)->unique()->filter($turkish)->values()->all();
        $this->assertSame([], $missing, 'lang/en.json dosyasında karşılığı olmayan panel metni var.');

        foreach ($english as $source => $text) {
            $marks = fn (string $value) => collect(preg_match_all('/(?<![a-z0-9]):[a-z_]+|\{[a-z]+\}/', $value, $found) ? $found[0] : [])->sort()->values()->all();
            $this->assertSame($marks($source), $marks($text), $source);
        }
    }

    public function test_an_english_administrator_sees_the_panel_in_english(): void
    {
        $this->actingAs($this->english($this->admin()), 'twill_users');
        $page = $this->page('Plain page', 'plain', ['template' => 'home']);
        $article = $this->article('Plain news', 'plain-news');
        $form = Form::query()->first();
        $type = app(TypeRepository::class)->create(['title' => 'Portfolio', 'published' => true, 'starter' => 'bos']);
        $term = app(TermRepository::class)->create(['type_id' => $type->id, 'published' => true, 'title' => ['tr' => 'Plain category']]);
        $entry = app(EntryRepository::class)->create(['type_id' => $type->id, 'published' => true, 'title' => ['tr' => 'Plain item'], 'slug' => ['tr' => 'plain-item']]);
        $this->reloadBlocks();

        $urls = ['', 'types', "types/$type->id/edit", "entries?tur=$type->id", "entries/$entry->id/edit", "terms?tur=$type->id", 'pages', "pages/$page->id/edit", "articles/$article->id/edit", 'articles', 'forms', "forms/$form->id/edit", 'redirects', 'users', 'media-library/medias',
            'gecmis', 'iki-asamali-giris', 'api-anahtarlari', 'bildirimler', 'ayar-paketi', 'yedekler', 'wordpress-aktarimi', 'form-yanitlari', 'tercih-kayitlari', 'tasarim-kutuphanesi', 'tasarim-kutuphanesi/sayfa', 'tasarim-kutuphanesi/hero-text', 'onizle'];

        foreach (array_keys(app(SectionRegistry::class)->all()) as $key) {
            array_push($urls, "ayarlar/$key", "ayarlar/$key/yayin", "ayarlar/$key/surum/1");
        }

        // Sayfada düz metin olarak duran Türkçe panel cümlesi; site içeriği ve çerez metinleri bu listede değildir.
        $sources = array_filter(array_keys(array_diff_assoc($this->texts(), array_combine($keys = array_keys($this->texts()), $keys))),
            fn (string $text) => mb_strlen($text) > 5 && preg_match('/[çğışöüÇĞİŞÖÜ]/u', $text) && ! str_contains($text, ':'));
        // İçerik olarak da saklanan hazır metinler.
        $content = [...collect(app(Settings::class)->live('gizlilik'))->flatten()->filter(fn (mixed $value) => is_string($value)), 'Erişilebilirlik', 'Yukarı dön', 'Duyuru', 'Telefon'];

        foreach ($urls as $url) {
            $response = $this->get('/admin/'.$url)->assertOk();
            $body = html_entity_decode(preg_replace_callback('/\\\\u([0-9a-f]{4})/i', fn (array $code) => mb_chr(hexdec($code[1])), $response->getContent()));
            $found = array_filter($sources, fn (string $text) => preg_match('/(?<![\pL\d])'.preg_quote($text, '/').'(?![\pL\d])/u', $body));
            $this->assertSame([], array_values(array_diff($found, $content)), "/admin/$url");
        }

        $this->get('/admin')->assertSee('General settings')->assertSee('<html dir="ltr" lang="en"', false);
    }

    /** Twill blok listesini süreç boyunca tutar; ilk istekten önce içerik üreten test onu yeniden okutur. */
    private function reloadBlocks(): void
    {
        app()->forgetInstance(TwillBlocks::class);
        Facades\TwillBlocks::clearResolvedInstance(TwillBlocks::class);
        TwillBlocks::$dynamicRepeaters = TwillBlocks::$loadedDynamicRepeaters = [];
        Facades\TwillBlocks::registerComponentBlocks('\\App\\View\\Components\\Twill\\Blocks', app_path('View/Components/Twill/Blocks'));
    }

    public function test_panel_language_does_not_change_the_site_or_other_users(): void
    {
        $admin = $this->english($this->admin());
        $page = $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $this->actingAs($admin, 'twill_users');
        $this->draftSettings('genel', ['name' => 'Kıyı']);

        $this->get('/')->assertOk()->assertSee('<html lang="tr"', false)->assertSee(__('site.skip_to_content', locale: 'tr'));
        $this->get('/admin/onizleme')->assertOk()->assertSee('<html lang="tr"', false)->assertSee(__('site.skip_to_content', locale: 'tr'));
        $this->get("/admin/pages/$page->id/edit")->assertOk()->assertSee('Ana sayfa');
        $this->assertSame('tr', app()->getLocale());

        $this->actingAs($this->editor(), 'twill_users')->get('/admin')->assertSee('Haberler ve duyurular')->assertDontSee('News and announcements');
    }

    public function test_default_panel_language_goes_through_draft_publish_and_revert(): void
    {
        $admin = $this->admin();
        $admin->language = null;
        $admin->save();
        $this->actingAs($admin, 'twill_users');
        $this->draftSettings('genel', ['panel_language' => 'en']);
        $this->get('/admin')->assertSee('Genel ayarlar');

        app(Publisher::class)->publish(['genel']);
        $this->get('/admin')->assertSee('General settings')->assertDontSee('Genel ayarlar');
        auth('twill_users')->logout();
        $this->get('/admin/login')->assertOk()->assertSee('lang="en"', false);

        // Kullanıcının kendi seçimi sitenin varsayılanından önce gelir.
        $admin->language = 'tr';
        $admin->save();
        $this->actingAs($admin, 'twill_users')->get('/admin')->assertSee('Genel ayarlar');

        app(Publisher::class)->restoreVersion('genel', 1);
        app(Publisher::class)->publish(['genel']);
        $this->assertSame('tr', app(Settings::class)->live('genel')['panel_language']);
    }

    public function test_an_editor_cannot_change_the_panel_language(): void
    {
        $this->actingAs($this->editor(), 'twill_users');
        $this->get('/admin/ayarlar/genel')->assertForbidden();
        $this->put('/admin/ayarlar/genel', ['panel_language' => 'en'])->assertForbidden();
        $this->assertSame('tr', app(Settings::class)->live('genel')['panel_language']);
    }

    public function test_api_messages_follow_the_requested_language(): void
    {
        $this->publishSettings('api', ['api_enabled' => true]);

        $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')->getJson('/api/v1')->assertUnauthorized()
            ->assertJsonPath('message', 'The key is missing, invalid, revoked or expired.');
        $this->withHeader('Accept-Language', '*')->getJson('/api/v1')->assertUnauthorized()
            ->assertJsonPath('message', 'Anahtar yok, geçersiz, iptal edilmiş veya süresi dolmuş.');
    }
}
