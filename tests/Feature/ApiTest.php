<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use App\Api\Scope;
use App\Models\ApiKey;
use App\Models\Article;
use App\Models\Page;
use App\Models\SettingLog;
use App\Panel\EditGuard;
use App\Repositories\TermRepository;
use App\Repositories\TypeRepository;
use App\Settings\Package;
use App\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden açılan anahtarlarla çalışan API. */
class ApiTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private ?User $owner = null;

    private function open(array $scopes, string $role = 'SUPERADMIN'): string
    {
        $this->publishSettings('api', ['api_enabled' => true, 'rate' => 600]);
        $this->owner = $role === 'SUPERADMIN' ? $this->admin() : $this->editor();

        return ApiKey::issue($this->owner, 'Deneme', array_column($scopes, 'value'), 30)[1];
    }

    private function api(string $key, string $method, string $path, array $data = []): TestResponse
    {
        Auth::forgetGuards();

        return $this->withToken($key)->json($method, "/api/v1/$path", $data);
    }

    public function test_api_is_closed_until_published_and_closing_keeps_the_keys(): void
    {
        $this->getJson('/api/v1')->assertNotFound();
        $this->draftSettings('api', ['api_enabled' => true]);
        $this->getJson('/api/v1')->assertNotFound();

        $key = $this->open([Scope::ReadContent]);
        $this->api($key, 'get', '')->assertOk()->assertJsonPath('scopes', ['content:read'])->assertHeaderMissing('Set-Cookie')->assertHeader('Cache-Control', 'no-store, private');

        $this->publishSettings('api', ['api_enabled' => false]);
        $this->api($key, 'get', '')->assertNotFound();
        $this->publishSettings('api', ['api_enabled' => true]);
        $this->api($key, 'get', '')->assertOk();
    }

    public function test_wrong_revoked_expired_and_ownerless_keys_are_refused(): void
    {
        $key = $this->open([Scope::ReadContent]);
        $this->getJson('/api/v1')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
        $this->getJson('/api/v1?api_key='.$key)->assertUnauthorized();
        $this->api($key.'x', 'get', '')->assertUnauthorized();

        $this->owner->forceFill(['published' => false])->saveQuietly();
        $this->api($key, 'get', '')->assertUnauthorized();
        $this->owner->forceFill(['published' => true])->saveQuietly();
        $this->api($key, 'get', '')->assertOk();

        $this->travel(31)->days();
        $this->api($key, 'get', '')->assertUnauthorized();
        $this->travelBack();
        ApiKey::query()->update(['revoked_at' => now()]);
        $this->api($key, 'get', '')->assertUnauthorized();
    }

    public function test_content_types_and_their_fields_are_read_and_written(): void
    {
        $key = $this->open([Scope::ReadContent, Scope::WriteContent, Scope::PublishContent]);
        $row = fn (string $type, string $label, array $more = []) => ['id' => $more['id'], 'type' => $type, 'label' => ['tr' => $label]] + $more;
        $type = app(TypeRepository::class)->create(['title' => 'Portfolyo', 'published' => true, 'repeaters' => ['fields' => [
            $row('metin', 'Müşteri', ['id' => 1, 'required' => true]), $row('sayi', 'Alan', ['id' => 2]), $row('secim', 'Durum', ['id' => 3, 'choices' => ['tr' => "Sürüyor\nBitti"]]),
            $row('galeri', 'Kareler', ['id' => 4]), $row('grup', 'Ekip', ['id' => 5]), $row('metin', 'Ad', ['id' => 6, 'child' => true]),
        ]]]);
        $other = app(TypeRepository::class)->create(['title' => 'Ekip', 'published' => true]);
        $term = app(TermRepository::class)->create(['type_id' => $type->id, 'published' => true, 'title' => ['tr' => 'Mimari'], 'languages' => [['value' => 'tr', 'published' => true]]]);
        $foreign = app(TermRepository::class)->create(['type_id' => $other->id, 'published' => true, 'title' => ['tr' => 'Yönetim'], 'languages' => [['value' => 'tr', 'published' => true]]]);

        $this->api($key, 'get', 'types')->assertOk()->assertJsonPath('items.0.title', 'Portfolyo')->assertJsonPath('items.0.categories.0.id', $term->id)
            ->assertJsonPath('items.0.fields.2.options', ['Sürüyor', 'Bitti'])->assertJsonPath('items.0.fields.4.fields.0.name', 'alan_6');

        $base = ['title' => ['tr' => 'Liman'], 'body' => ['tr' => '<p>Metin</p>'], 'content_type' => $type->id, 'categories' => [$term->id]];
        $this->api($key, 'post', 'entries', ['content_type' => null] + $base)->assertUnprocessable();
        $this->api($key, 'post', 'entries', $base + ['fields' => ['alan_2' => 5]])->assertUnprocessable()->assertJsonValidationErrors('alan_1.tr');
        $this->api($key, 'post', 'entries', $base + ['fields' => ['alan_1' => ['tr' => 'x'], 'alan_99' => 'x']])->assertUnprocessable();
        $this->api($key, 'post', 'entries', $base + ['fields' => ['alan_1' => ['tr' => 'x'], 'alan_3' => 'Yok']])->assertUnprocessable();
        $this->api($key, 'post', 'entries', $base + ['fields' => ['alan_1' => ['tr' => 'x'], 'gorsel_4' => [999]]])->assertUnprocessable();
        $this->api($key, 'post', 'entries', ['categories' => [$foreign->id]] + $base + ['fields' => ['alan_1' => ['tr' => 'x']]])->assertUnprocessable();

        $made = $this->api($key, 'post', 'entries', $base + ['fields' => ['alan_1' => ['tr' => 'Mavi Liman'], 'alan_2' => 12.5, 'alan_3' => 'Bitti', 'alan_5' => [['alan_6' => ['tr' => 'Deniz']]]]])
            ->assertSuccessful()->assertJsonPath('status', 'draft')->assertJsonPath('content_type', $type->id)->assertJsonPath('fields.alan_2', 12.5)->assertJsonPath('fields.alan_5.0.alan_6.tr', 'Deniz')->json();
        $this->get('/portfolyo/liman')->assertNotFound();
        $open = $this->api($key, 'post', "entries/{$made['id']}/publish", ['version' => $made['version']])->assertOk()->json();
        $this->get('/portfolyo/liman')->assertOk()->assertSee('Mavi Liman')->assertSee('Metin');

        // Gönderilmeyen alanlar, kategoriler ve metin kalır.
        $this->api($key, 'patch', "entries/{$made['id']}", ['version' => $open['version'], 'fields' => ['alan_2' => null, 'alan_3' => 'Sürüyor']])->assertOk()
            ->assertJsonPath('fields.alan_1.tr', 'Mavi Liman')->assertJsonPath('fields.alan_2', null)->assertJsonPath('fields.alan_3', 'Sürüyor')->assertJsonPath('categories', [$term->id])->assertJsonPath('body.tr', '<p>Metin</p>');
        $this->api($key, 'get', "entries?content_type=$other->id")->assertOk()->assertJsonPath('total', 0);
        $this->api($key, 'get', "entries?content_type=$type->id")->assertOk()->assertJsonPath('items.0.urls.tr', url('/portfolyo/liman'));
    }

    public function test_guessing_and_request_rate_are_limited(): void
    {
        $key = $this->open([Scope::ReadContent]);
        $this->publishSettings('api', ['rate' => 10]);

        for ($i = 0; $i < 10; $i++) {
            $this->api($key, 'get', '')->assertOk();
        }

        $this->api($key, 'get', '')->assertTooManyRequests()->assertHeader('Retry-After');

        for ($i = 0; $i < 20; $i++) {
            $this->api('site_yanlis', 'get', '')->assertUnauthorized();
        }

        $this->api('site_yanlis', 'get', '')->assertTooManyRequests();
    }

    public function test_plain_http_is_refused_on_the_live_site(): void
    {
        $key = $this->open([Scope::ReadContent]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->api($key, 'get', '')->assertForbidden();
        $this->withToken($key)->getJson('https://localhost/api/v1')->assertOk();
    }

    public function test_draft_is_created_edited_published_and_trashed(): void
    {
        $this->page('Haberler', 'haberler', ['template' => 'news']);
        $key = $this->open([Scope::ReadContent, Scope::WriteContent, Scope::PublishContent]);

        $made = $this->api($key, 'post', 'articles', [
            'title' => ['tr' => 'Yeni atölye'], 'summary' => ['tr' => 'Kısa özet'], 'kind' => 'announcement', 'publish_at' => '2026-01-05T10:00:00+03:00',
            'body' => ['tr' => '<p onclick="x()">Metin <strong>kalın</strong></p><script>alert(1)</script>'],
        ])->assertCreated()->assertJsonPath('status', 'draft')->assertJsonPath('body.tr', '<p>Metin <strong>kalın</strong></p>')->assertJsonPath('kind', 'announcement')->json();

        $this->assertSame(strtotime('2026-01-05T10:00:00+03:00'), strtotime($made['publish_at']));
        $this->get('/haberler/yeni-atolye')->assertNotFound();

        $live = $this->api($key, 'post', "articles/{$made['id']}/publish", ['version' => $made['version']])->assertOk()->assertJsonPath('status', 'published')->json();
        $this->get('/haberler/yeni-atolye')->assertOk()->assertSee('Metin <strong>kalın</strong>', false);

        // Yalnızca gönderilen alan değişir.
        $edited = $this->api($key, 'patch', "articles/{$made['id']}", ['version' => $live['version'], 'title' => ['tr' => 'Atölye açıldı']])->assertOk()->json();
        // PATCH'i kesen güvenlik duvarının arkasında aynı istek POST ile gider.
        $edited = $this->api($key, 'post', "articles/{$made['id']}?_method=PATCH", ['version' => $edited['version'], 'title' => ['tr' => 'Atölye açıldı']])->assertOk()->json();
        $this->assertSame([$live['body'], $live['summary'], $live['slug'], $live['publish_at'], 'published'], [$edited['body'], $edited['summary'], $edited['slug'], $edited['publish_at'], $edited['status']]);
        $this->get('/haberler/yeni-atolye')->assertSee('Atölye açıldı');

        // Panelin sürümlerinde sahibinin adıyla durur ve oradan geri alınabilir.
        $this->assertSame($this->owner->id, Article::query()->sole()->revisions()->reorder('id', 'desc')->first()->user_id);

        $this->api($key, 'delete', "articles/{$made['id']}", ['version' => $edited['version']])->assertOk();
        $this->get('/haberler/yeni-atolye')->assertNotFound();
        $this->assertSoftDeleted('articles', ['id' => $made['id']]);
    }

    public function test_stale_version_does_not_overwrite_a_panel_edit(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda', ['blocks' => [$this->textBlock(1, 'İlk')]]);
        $key = $this->open([Scope::ReadContent, Scope::WriteContent, Scope::PublishContent]);
        $read = $this->api($key, 'get', "pages/$page->id")->assertOk()->json();

        $this->api($key, 'patch', "pages/$page->id", ['title' => ['tr' => 'X']])->assertUnprocessable()->assertJsonValidationErrorFor('version');
        $page->touch();
        $this->api($key, 'patch', "pages/$page->id", ['version' => $read['version'], 'title' => ['tr' => 'X']])->assertConflict();
        $this->assertSame('Hakkımızda', $page->fresh()->title);
    }

    public function test_block_built_pages_keep_their_blocks_and_media(): void
    {
        $page = $this->page('Hizmetler', 'hizmetler', ['blocks' => [$this->textBlock(1, 'Birinci'), $this->textBlock(2, 'İkinci')]]);
        $key = $this->open([Scope::ReadContent, Scope::WriteContent, Scope::PublishContent]);
        $read = $this->api($key, 'get', "pages/$page->id")->assertJsonPath('body', null)->assertJsonPath('body_editable', false)->json();

        $this->api($key, 'patch', "pages/$page->id", ['version' => $read['version'], 'body' => ['tr' => '<p>Ezer</p>']])->assertUnprocessable()->assertJsonValidationErrorFor('body');
        $this->api($key, 'patch', "pages/$page->id", ['version' => $read['version'], 'summary' => ['tr' => 'Yeni özet']])->assertOk();
        $this->get('/hizmetler')->assertSee('Birinci')->assertSee('İkinci');
    }

    public function test_pending_panel_draft_is_not_published_by_an_api_edit(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda');
        $page->revisions()->create(['payload' => json_encode(['title' => ['tr' => 'Bekleyen taslak'], 'cmsSaveType' => 'draft-revision'])]);
        $key = $this->open([Scope::ReadContent, Scope::WriteContent, Scope::PublishContent]);
        $version = $this->api($key, 'get', "pages/$page->id")->json('version');

        $this->api($key, 'patch', "pages/$page->id", ['version' => $version, 'summary' => ['tr' => 'Özet']])->assertOk()->assertJsonPath('title.tr', 'Hakkımızda');
    }

    public function test_scope_and_owner_permission_both_limit_the_key(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda');
        $version = fn () => app(EditGuard::class)::version("pages:$page->id");

        $reader = $this->open([Scope::ReadContent]);
        $this->api($reader, 'post', 'pages', ['title' => ['tr' => 'X']])->assertForbidden();
        $this->api($reader, 'get', 'settings')->assertForbidden();

        // Yayındaki içeriği değiştirmek ve silmek yayımlama izni ister.
        $writer = ApiKey::issue($this->owner, 'Yazar', ['content:read', 'content:write'], null)[1];
        $this->api($writer, 'patch', "pages/$page->id", ['version' => $version(), 'title' => ['tr' => 'X']])->assertForbidden();
        $this->api($writer, 'delete', "pages/$page->id", ['version' => $version()])->assertForbidden();
        $this->api($writer, 'post', "pages/$page->id/publish", ['version' => $version()])->assertForbidden();
        $this->api($writer, 'post', 'pages', ['title' => ['tr' => 'Taslak']])->assertCreated();

        // Editörün anahtarı, kapsamı geniş olsa da editörün göremediği ayara ulaşamaz.
        $editor = ApiKey::issue($this->editor(), 'Editör', array_column(Scope::cases(), 'value'), null)[1];
        $this->api($editor, 'get', 'settings/genel')->assertForbidden();
        $this->api($editor, 'patch', 'settings/genel', ['version' => 0, 'values' => ['name' => 'X']])->assertForbidden();
        $this->assertSame('Hakkımızda', $page->fresh()->title);
    }

    public function test_settings_are_only_drafted_and_secrets_never_leave(): void
    {
        $key = $this->open(Scope::cases());
        $this->assertNotContains('yetkiler', $this->api($key, 'get', 'settings')->json('items.*.section'));
        $this->api($key, 'get', 'settings/yetkiler')->assertNotFound();
        $this->api($key, 'get', 'settings/api')->assertNotFound();
        $this->api($key, 'get', 'settings/eposta')->assertNotFound();
        $this->assertNotContains('mailchimp_key', $this->api($key, 'get', 'settings/entegrasyonlar')->assertOk()->json('fields.*.name'));
        $this->api($key, 'patch', 'settings/entegrasyonlar', ['version' => 0, 'values' => ['mailchimp_key' => 5]])->assertUnprocessable();

        $read = $this->api($key, 'get', 'settings/genel')->json();
        $this->api($key, 'patch', 'settings/genel', ['version' => $read['version'], 'values' => ['email' => 'bozuk']])->assertUnprocessable();
        $this->api($key, 'patch', 'settings/genel', ['version' => $read['version'], 'values' => ['phone' => '0212 111 11 11']])->assertOk()->assertJsonPath('draft.phone', '0212 111 11 11');
        app(Settings::class)->reload();
        $this->assertNotSame('0212 111 11 11', app(Settings::class)->get('genel.phone'));
        $this->api($key, 'patch', 'settings/genel', ['version' => $read['version'], 'values' => ['phone' => '1']])->assertConflict();
    }

    public function test_upload_accepts_images_only_and_can_be_used_as_cover(): void
    {
        Storage::fake(config('twill.media_library.disk'));
        $key = $this->open([Scope::ReadContent, Scope::WriteContent]);
        $send = fn (UploadedFile $file) => $this->withToken($key)->post('/api/v1/media', ['file' => $file, 'alt_text' => 'Bahçe'], ['Accept' => 'application/json']);

        $send(UploadedFile::fake()->createWithContent('kabuk.php', '<?php echo 1;'))->assertUnprocessable();
        $send(UploadedFile::fake()->createWithContent('kabuk.jpg', '<?php echo 1;'))->assertUnprocessable();
        $media = $send(UploadedFile::fake()->image('bahce.jpg', 1600, 900))->assertCreated()->assertJsonPath('alt_text', 'Bahçe')->json();

        $this->api($key, 'post', 'pages', ['title' => ['tr' => 'Bahçe'], 'cover_id' => $media['id']])->assertCreated()->assertJsonPath('cover.id', $media['id']);
        $this->api($key, 'post', 'pages', ['title' => ['tr' => 'Bahçe'], 'cover_id' => 999999])->assertUnprocessable();
        $this->api($key, 'get', 'media?search=bahce')->assertJsonPath('total', 1);
    }

    public function test_panel_rules_apply_to_api_content(): void
    {
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $home = Page::query()->sole();
        $key = $this->open([Scope::ReadContent, Scope::WriteContent, Scope::PublishContent]);
        $this->api($key, 'post', 'pages', ['title' => ['tr' => 'Panel'], 'slug' => ['tr' => 'admin']])->assertUnprocessable();
        $this->api($key, 'post', 'pages', ['summary' => ['tr' => 'Başlıksız']])->assertUnprocessable();
        $this->api($key, 'post', 'articles', ['title' => ['tr' => 'X'], 'category' => 'olmayan'])->assertUnprocessable();

        $version = $this->api($key, 'get', "pages/$home->id")->json('version');
        $this->api($key, 'post', "pages/$home->id/unpublish", ['version' => $version])->assertUnprocessable();
        $this->api($key, 'delete', "pages/$home->id", ['version' => $version])->assertUnprocessable();
        $this->api($key, 'post', 'pages', ['title' => ['tr' => 'Ekip'], 'parent_id' => $home->id])->assertUnprocessable();
        $about = $this->page('Kurumsal', 'kurumsal');
        $team = $this->api($key, 'post', 'pages', ['title' => ['tr' => 'Ekip'], 'parent_id' => $about->id])->assertSuccessful()->assertJsonPath('parent_id', $about->id)->json();
        $this->assertStringEndsWith('/kurumsal/ekip', $team['urls']['tr']);
        $version = $this->api($key, 'get', "pages/$about->id")->json('version');
        $this->api($key, 'delete', "pages/$about->id", ['version' => $version])->assertUnprocessable()->assertJsonPath('message', 'Alt sayfası olan sayfa silinemez. Önce alt sayfalarını taşıyın veya silin.');
        $this->api($key, 'patch', "pages/{$team['id']}", ['version' => $team['version'], 'parent_id' => null])->assertOk()->assertJsonPath('parent_id', null);

        // Panelden kaydedilmiş sayfada da yeni üst sayfa denetlenir.
        $this->actingAs($this->owner, 'twill_users')->putJson("/admin/pages/{$team['id']}", ['title' => ['tr' => 'Ekip'], 'slug' => ['tr' => 'ekip'], 'template' => 'standard', 'published' => true, 'parent_id' => 0, 'ust_sayfa' => $about->id, 'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => []])->assertOk();
        $read = fn () => $this->api($key, 'get', "pages/{$team['id']}")->assertJsonPath('parent_id', $about->id)->json('version');

        foreach ([$team['id'], $home->id, 999999] as $wrong) {
            $this->api($key, 'patch', "pages/{$team['id']}", ['version' => $read(), 'parent_id' => $wrong])->assertUnprocessable();
        }

        $this->api($key, 'patch', "pages/{$team['id']}", ['version' => $read(), 'title' => ['tr' => 'Ekibimiz']])->assertOk()->assertJsonPath('parent_id', $about->id);
        $this->api($key, 'get', 'pages/999')->assertNotFound()->assertJsonStructure(['message']);
        $this->api($key, 'get', 'olmayan')->assertNotFound();
    }

    public function test_only_the_administrator_manages_keys_and_the_key_is_shown_once(): void
    {
        $this->actingAs($this->editor(), 'twill_users');
        $this->get('/admin/api-anahtarlari')->assertForbidden();
        $this->post('/admin/api-anahtarlari', ['ad' => 'X', 'izinler' => ['content:read']])->assertForbidden();
        $this->get('/admin/ayarlar/api')->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users');
        $page = $this->post('/admin/api-anahtarlari', ['ad' => 'Stok yazılımı', 'izinler' => ['content:read'], 'sure' => '90'])->assertOk();
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->assertSame(1, preg_match('/value="(site_\w{48})"/', $page->getContent(), $match));

        // MCP kapalıyken bağlantı bilgisi yok; açılınca anahtar yerleşmiş satırlar yalnızca bu yanıtta görünür.
        $page->assertDontSee('claude mcp add');
        $key = ApiKey::query()->sole();
        $this->assertSame(hash('sha256', $match[1]), $key->hash);
        $this->get('/admin/api-anahtarlari')->assertOk()->assertSee('Stok yazılımı')->assertDontSee($match[1])->assertDontSee($key->hash);
        $this->get('/admin/gecmis')->assertSee('API anahtarı açıldı')->assertDontSee($match[1]);
        $this->assertStringNotContainsString('site_', json_encode([SettingLog::all(), app(Package::class)->export()]));

        $this->post('/admin/api-anahtarlari', ['ad' => 'X', 'izinler' => ['hepsi']])->assertSessionHasErrors();
        $this->delete("/admin/api-anahtarlari/$key->id")->assertRedirect();
        $this->assertNotNull($key->fresh()->revoked_at);
        $this->delete("/admin/api-anahtarlari/$key->id")->assertNotFound();
    }

    public function test_turning_mcp_on_leads_to_a_ready_connection(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('api', ['mcp_enabled' => true], type: 'yayinla')->assertJson(['redirect' => route('twill.api-anahtarlari.index')]);
        $this->get('/admin/api-anahtarlari')->assertOk()->assertSee('value="content:write" checked', false)->assertDontSee('value="content:publish" checked', false);

        $page = $this->post('/admin/api-anahtarlari', ['ad' => 'Claude Code', 'izinler' => ['content:read'], 'sure' => '90'])->assertOk()
            ->assertSee(url('api/mcp'))->assertDontSee(url('api/v1'));
        $this->assertSame(1, preg_match('/value="(site_\w{48})"/', $page->getContent(), $match));
        $page->assertSee('claude mcp add --transport http site '.url('api/mcp').' --header "Authorization: Bearer '.$match[1].'"')->assertSee('mcpServers');

        $this->get('/admin/api-anahtarlari')->assertOk()->assertSee('Bearer ANAHTARINIZ')->assertDontSee($match[1]);
        $this->get('/admin/ayarlar/api')->assertOk()->assertSee('Bağlantı bilgileri')->assertSee('MCP adresi:')->assertDontSee('API adresi:');
        // Geçerli anahtar varken ayarı yayımlamak başka ekrana götürmez.
        $this->save('api', ['rate' => 90], type: 'yayinla')->assertOk()->assertJsonMissingPath('redirect');
    }
}
