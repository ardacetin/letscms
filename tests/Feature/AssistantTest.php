<?php

namespace Tests\Feature;

use A17\Twill\Models\Media;
use App\Assistant\Assistant;
use App\Assistant\Usage;
use App\Settings\Package;
use App\Settings\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelin yapay zekâ yardımcısı. Servislerin yerine sahte yanıt konur; gerçek istek çıkmaz. */
class AssistantTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const KEY = 'cok-gizli-yapay-zeka-anahtari-7391';

    private const URLS = [
        'claude' => 'https://api.anthropic.com/v1/messages',
        'openai' => 'https://api.openai.com/v1/responses',
        'gemini' => 'https://generativelanguage.googleapis.com/v1/interactions',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->actingAs($this->admin(), 'twill_users');
    }

    private function connect(string $provider = 'claude', array $more = []): void
    {
        $this->save('yapay-zeka', $more + ['enabled' => true, 'provider' => $provider, $provider.'_key' => self::KEY])->assertOk();
        $this->publish('yapay-zeka')->assertSessionHasNoErrors();
    }

    /** Servisin kendi yanıt biçimi. @param array<string, string> $texts */
    private static function reply(string $provider, array $texts, array $more = []): array
    {
        $json = json_encode(['results' => collect($texts)->map(fn (string $text, string $id) => ['id' => $id, 'text' => $text])->values()->all()]);

        return $more + match ($provider) {
            'claude' => ['stop_reason' => 'end_turn', 'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => $json]], 'usage' => ['input_tokens' => 120, 'output_tokens' => 30]],
            'openai' => ['status' => 'completed', 'output' => [['type' => 'reasoning'], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $json]]]], 'usage' => ['input_tokens' => 120, 'output_tokens' => 30]],
            'gemini' => ['status' => 'completed', 'steps' => [['type' => 'thought'], ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => $json]]]], 'usage' => ['total_input_tokens' => 120, 'total_output_tokens' => 20, 'total_thought_tokens' => 10]],
        };
    }

    private function ask(array $data = [], array $item = [])
    {
        return $this->postJson('/admin/yapay-zeka', $data + ['task' => 'duzelt', 'locale' => 'tr', 'items' => [
            $item + ['id' => 'summary', 'text' => 'Merhba dünya', 'html' => false, 'label' => 'Özet', 'max' => 300],
        ]]);
    }

    public function test_the_helper_is_drafted_published_and_reverted_in_the_panel(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda');
        Http::fake(['*' => Http::response(self::reply('claude', ['summary' => 'Merhaba dünya']))]);
        $edit = "/admin/pages/$page->id/edit";
        $this->get($edit)->assertOk()->assertDontSee('yz-ayar');
        $this->ask()->assertNotFound();

        $this->save('yapay-zeka', ['enabled' => true, 'claude_key' => self::KEY])->assertOk();
        $this->get($edit)->assertDontSee('yz-ayar');
        $this->ask()->assertNotFound();

        $this->publish('yapay-zeka')->assertSessionHasNoErrors();
        $this->get($edit)->assertSee('yz-ayar')->assertDontSee(self::KEY);
        $this->ask()->assertOk()->assertExactJson(['results' => ['summary' => 'Merhaba dünya']]);
        $this->assertStringNotContainsString('yz-ayar', $this->get('/hakkimizda')->getContent());

        $this->post('/admin/ayarlar/yapay-zeka/surum/1');
        $this->publish('yapay-zeka');
        $this->get($edit)->assertDontSee('yz-ayar');
        $this->ask()->assertNotFound();
        Http::assertSentCount(1);
    }

    public static function providers(): array
    {
        return [['claude'], ['openai'], ['gemini']];
    }

    #[DataProvider('providers')]
    public function test_each_service_receives_the_text_with_the_owners_key(string $provider): void
    {
        $this->connect($provider, ['voice' => 'Okura siz diye seslen.']);
        Http::fake([self::URLS[$provider] => Http::response(self::reply($provider, ['summary' => 'Merhaba dünya']))]);
        $this->ask()->assertOk()->assertExactJson(['results' => ['summary' => 'Merhaba dünya']]);

        Http::assertSent(function (Request $request) use ($provider) {
            $body = $request->data();
            [$header, $rules, $schema, $input] = match ($provider) {
                'claude' => [['x-api-key', self::KEY], $body['system'], $body['output_config']['format'], $body['messages'][0]['content'][0]['text']],
                'openai' => [['Authorization', 'Bearer '.self::KEY], $body['instructions'], $body['text']['format'], $body['input'][0]['content'][0]['text']],
                'gemini' => [['x-goog-api-key', self::KEY], $body['system_instruction'], $body['response_format'], $body['input'][0]['text']],
            };

            return $request->hasHeader(...$header) && str_contains($rules, 'Okura siz diye seslen.') && str_contains($rules, 'Türkçe (tr)')
                && $schema['schema']['required'] === ['results'] && str_contains($input, 'Merhba dünya') && str_contains($input, '"en_cok":300')
                && ($provider === 'claude' ? $request->hasHeader('anthropic-version', '2026-10-21') : $body['store'] === false)
                && ! array_key_exists('temperature', $body);
        });
        $this->assertSame(['requests' => 1, 'input_tokens' => 120, 'output_tokens' => 30], app(Usage::class)->month());
    }

    public function test_translation_names_both_languages_and_keeps_only_allowed_markup(): void
    {
        $this->connect();
        Http::fake(['*' => Http::response(self::reply('claude', [
            'text' => '<p onclick="x()">Hello <strong>world</strong></p><script>alert(1)</script><a href="javascript:alert(1)">x</a>', 'title' => '<b>Title</b> 3 < 5',
        ]))]);
        $data = ['task' => 'cevir', 'locale' => 'en', 'items' => [
            ['id' => 'text', 'text' => '<p>Merhaba <strong>dünya</strong></p>', 'html' => true, 'label' => 'Metin'],
            ['id' => 'title', 'text' => 'Başlık', 'html' => false, 'label' => 'Başlık'],
        ]];
        $this->ask($data)->assertUnprocessable()->assertJsonStructure(['source']);
        $this->ask($data + ['source' => 'en'])->assertUnprocessable();
        $results = $this->ask($data + ['source' => 'tr'])->assertOk()->json('results');

        $this->assertSame('Title 3 < 5', $results['title']);
        $this->assertStringStartsWith('<p>Hello <strong>world</strong></p>', $results['text']);
        $this->assertStringNotContainsString('script', $results['text']);
        Http::assertSent(fn (Request $request) => str_contains($request['system'], 'English (en)') && str_contains($request['messages'][0]['content'][0]['text'], '"kaynak_dil":"Türkçe"'));
    }

    public function test_a_table_survives_only_where_one_was_sent(): void
    {
        $this->connect();
        $table = '<table><tbody><tr><th><p>Süre</p></th></tr><tr><td><p>2 hafta</p></td></tr></tbody></table>';
        Http::fake(['*' => Http::response(self::reply('claude', ['summary' => $table.'<script>alert(1)</script>']))]);

        $this->ask(item: ['text' => str_replace('hafta', 'hfta', $table), 'html' => true])->assertOk()->assertJsonPath('results.summary', $table);
        $this->ask(item: ['text' => '<p>Süre</p>', 'html' => true])->assertUnprocessable();
    }

    public function test_requests_are_checked_before_anything_is_sent(): void
    {
        $this->connect();
        Http::fake();
        $this->ask(['task' => 'sil'])->assertUnprocessable();
        $this->ask(['locale' => 'xx'])->assertUnprocessable();
        $this->ask([], ['text' => ''])->assertUnprocessable();
        $this->ask(['task' => 'yaz'], ['text' => ''])->assertUnprocessable()->assertJsonStructure(['instruction']);
        $this->ask(['task' => 'sayfadan'], ['text' => ''])->assertUnprocessable()->assertJsonStructure(['context']);
        $this->ask(['task' => 'gorsel'], ['text' => ''])->assertUnprocessable()->assertJsonStructure(['media']);
        $this->ask(['task' => 'gorsel', 'media' => 999999], ['text' => ''])->assertNotFound();
        $this->ask(['items' => array_map(fn (int $i) => ['id' => "a$i", 'text' => str_repeat('a', 9000), 'html' => false, 'label' => 'A'], [1, 2, 3])])
            ->assertUnprocessable()->assertJsonFragment(['message' => 'Metin tek seferde işlenemeyecek kadar uzun. Daha kısa bir bölümle deneyin.']);
        Http::assertNothingSent();
        $this->assertSame(0, app(Usage::class)->month()['requests']);
    }

    public function test_alternative_text_is_written_from_a_small_copy_of_the_image(): void
    {
        $this->connect();
        Storage::fake(config('twill.media_library.disk'));
        $image = imagecreatetruecolor(3000, 1500);
        ob_start();
        imagepng($image);
        Storage::disk(config('twill.media_library.disk'))->put('deneme/buyuk.png', ob_get_clean());
        Storage::disk(config('twill.media_library.disk'))->put('deneme/bozuk.png', 'görsel değil');
        $media = fn (string $file) => Media::query()->create(['uuid' => "deneme/$file", 'filename' => $file, 'width' => 3000, 'height' => 1500, 'alt_text' => '', 'caption' => ''])->id;
        Http::fake(['*' => Http::response(self::reply('claude', ['alt' => 'Kıyıda iki balıkçı ağ topluyor.']))]);
        $item = ['id' => 'alt', 'text' => '', 'label' => 'Alternatif metin', 'max' => null];

        $this->ask(['task' => 'gorsel', 'media' => $media('buyuk.png')], $item)->assertOk()->assertJsonPath('results.alt', 'Kıyıda iki balıkçı ağ topluyor.');
        Http::assertSent(function (Request $request) {
            $source = $request['messages'][0]['content'][0]['source'];
            [$width, $height, $type] = getimagesizefromstring(base64_decode($source['data']));

            return [$width, $height, $type, $source['media_type']] === [1024, 512, IMAGETYPE_JPEG, 'image/jpeg'];
        });
        $this->ask(['task' => 'gorsel', 'media' => $media('bozuk.png')], $item)->assertUnprocessable()->assertJsonPath('message', 'Görsel okunamadı. Dosyayı JPG veya PNG olarak yeniden yükleyip deneyin.');
        Http::assertSentCount(1);
    }

    public static function failures(): array
    {
        return [
            'anahtar' => ['claude', ['error' => ['message' => 'Merhba dünya']], 401, 'Claude anahtarı kabul etmedi (yanıt kodu 401)', 0],
            'bakiye' => ['openai', [], 429, 'ChatGPT hesabının bakiyesi veya istek sınırı doldu', 0],
            'model adı' => ['gemini', [], 404, 'model adını denetlemeli', 0],
            'servis kapalı' => ['claude', [], 529, 'Claude şu anda yanıt veremiyor', 0],
            'ret (Claude)' => ['claude', ['stop_reason' => 'refusal', 'content' => []], 200, 'yanıt vermeyi reddetti', 1],
            'ret (ChatGPT)' => ['openai', ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'x']]]]], 200, 'yanıt vermeyi reddetti', 1],
            'uzun (Claude)' => ['claude', ['stop_reason' => 'max_tokens', 'content' => []], 200, 'kadar uzun', 1],
            'uzun (ChatGPT)' => ['openai', ['status' => 'incomplete', 'incomplete_details' => ['reason' => 'max_output_tokens']], 200, 'kadar uzun', 1],
            'uzun (Gemini)' => ['gemini', ['status' => 'incomplete'], 200, 'kadar uzun', 1],
            'şema dışı' => ['claude', ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Tabii, işte metin:']]], 200, 'okunabilir bir sonuç döndürmedi', 1],
            'eksik öğe' => ['claude', ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"results":[{"id":"baska","text":"a"}]}']]], 200, 'okunabilir bir sonuç döndürmedi', 1],
        ];
    }

    #[DataProvider('failures')]
    public function test_a_failure_says_what_to_do_and_is_not_logged(string $provider, array $body, int $status, string $message, int $counted): void
    {
        $this->connect($provider);
        Http::fake(['*' => Http::response($body, $status)]);
        Log::spy();
        $this->assertStringContainsString($message, $this->ask()->assertUnprocessable()->json('message'));
        Log::shouldNotHaveReceived('error');
        // Metin üretilmeyen istek hakka yazılmaz.
        $this->assertSame($counted, app(Usage::class)->month()['requests']);
    }

    public function test_an_unreachable_service_is_reported(): void
    {
        $this->connect();
        Http::fake(fn () => throw new ConnectionException('Merhba dünya'));
        $this->assertStringContainsString('Claude adresine ulaşılamadı', $this->ask()->assertUnprocessable()->json('message'));
    }

    public function test_the_monthly_limit_stops_requests_until_the_next_month(): void
    {
        $this->connect('claude', ['monthly_limit' => 2]);
        Http::fake(['*' => Http::response(self::reply('claude', ['summary' => 'Merhaba dünya']))]);
        $this->ask()->assertOk();
        $this->ask()->assertOk();
        $this->assertStringContainsString('istek sınırı doldu', $this->ask()->assertUnprocessable()->json('message'));
        Http::assertSentCount(2);
        $this->get('/admin/ayarlar/yapay-zeka/yayin')->assertSee('2 istek (sınır 2)');

        $this->travel(32)->days();
        $this->ask()->assertOk();
    }

    public function test_too_many_requests_in_a_minute_are_refused(): void
    {
        $this->connect();
        Http::fake(['*' => Http::response(self::reply('claude', ['summary' => 'Merhaba dünya']))]);

        for ($i = 0; $i < 30; $i++) {
            $this->ask()->assertOk();
        }

        $this->ask()->assertTooManyRequests()->assertJsonPath('message', 'Çok sık istek gönderildi. Bir dakika bekleyip yeniden deneyin.');
    }

    public function test_only_people_who_can_edit_use_it_and_only_the_administrator_sets_it_up(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda');
        $this->connect();
        Http::fake(['*' => Http::response(self::reply('claude', ['summary' => 'Merhaba dünya']))]);
        $editor = $this->editor();

        $this->actingAs($editor, 'twill_users');
        $this->ask()->assertOk();
        $this->get("/admin/pages/$page->id/edit")->assertSee('yz-ayar');
        $this->get('/admin/ayarlar/yapay-zeka')->assertForbidden();
        $this->save('yapay-zeka', ['enabled' => false])->assertForbidden();
        $this->publish('yapay-zeka')->assertForbidden();
        $this->post('/admin/yapay-zeka-dene')->assertForbidden();

        $this->publishSettings('yapay-zeka', ['editors' => false]);
        $this->ask()->assertForbidden();
        $this->get("/admin/pages/$page->id/edit")->assertOk()->assertDontSee('yz-ayar');

        $this->app['auth']->guard('twill_users')->logout();
        $this->ask()->assertUnauthorized();
        Http::assertSentCount(1);
    }

    public function test_it_stays_off_without_a_key_and_the_connection_test_costs_nothing(): void
    {
        $this->save('yapay-zeka', ['enabled' => true, 'provider' => 'gemini'])->assertOk();
        $this->publish('yapay-zeka')->assertSessionHasNoErrors();
        $this->assertFalse(app(Assistant::class)->enabled());
        $this->post('/admin/yapay-zeka-dene')->assertSessionHasErrors(['sina' => 'Gemini için API anahtarını yazıp taslağı kaydedin.']);
        $this->save('yapay-zeka', ['gemini_model' => '../files'])->assertUnprocessable();

        $this->save('yapay-zeka', ['gemini_key' => self::KEY])->assertOk();
        Http::fake(['generativelanguage.googleapis.com/v1/models/gemini-3.8-flash' => Http::response(['name' => 'models/gemini-3.8-flash']), '*' => Http::response([], 404)]);
        $this->assertStringContainsString('gemini-3.8-flash modeli kullanılabiliyor', $this->post('/admin/yapay-zeka-dene')->getSession()->get('durum'));
        $this->save('yapay-zeka', ['gemini_model' => 'gemini-0'])->assertOk();
        $this->assertStringContainsString('model adını denetlemeli', $this->post('/admin/yapay-zeka-dene')->assertSessionHasErrors('sina')->getSession()->get('errors')->get('sina')[0]);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->hasHeader('x-goog-api-key', self::KEY));
        $this->assertSame(0, app(Usage::class)->month()['requests']);
    }

    public function test_the_key_and_the_texts_are_never_stored_in_the_open(): void
    {
        $this->connect('openai');
        Http::fake(['*' => Http::response(self::reply('openai', ['summary' => 'Merhaba dünya']))]);
        $this->ask()->assertOk();

        foreach (DB::connection()->getSchemaBuilder()->getTableListing(schemaQualified: false) as $table) {
            $rows = json_encode(DB::table($table)->get(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $this->assertStringNotContainsString(self::KEY, $rows, $table);
            $this->assertStringNotContainsString('Merhba dünya', $rows, $table);
        }

        foreach (['/admin/ayarlar/yapay-zeka', '/admin/ayarlar/yapay-zeka/yayin', '/admin/gecmis'] as $url) {
            $this->assertStringNotContainsString(self::KEY, $this->get($url)->assertOk()->getContent(), $url);
        }
    }

    public function test_the_choice_of_service_stays_with_the_site(): void
    {
        $this->connect('openai', ['voice' => 'Kurum içi not', 'monthly_limit' => 40]);
        $package = json_encode(app(Package::class)->export(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('Kurum içi not', $package);
        $this->assertStringNotContainsString(self::KEY, $package);
        $this->assertStringNotContainsString('openai', $package);
        $section = app(Settings::class)->live('yapay-zeka');
        // Eski sürümün yazdığı içerikte olmayan alan varsayılanla tamamlanır, seçilenler durur.
        $this->assertSame(['openai', 40, null], [$section['provider'], $section['monthly_limit'], $section['openai_model']]);
    }
}
