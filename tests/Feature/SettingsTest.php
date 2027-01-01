<?php

namespace Tests\Feature;

use A17\Twill\Models\User;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Mail\FormMessage;
use App\Models\Form;
use App\Models\Page;
use App\Models\SettingLog;
use App\Repositories\SettingSectionRepository;
use App\Settings\Installer;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden yönetilen ayarların ortak akışı: taslak, önizleme, yayın, geri alma, yetki. */
class SettingsTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;
    use ManagesSettings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
    }

    /** Panelin formu gibi: bütün alanlar, değişenlerle birlikte gönderilir. */
    /** Belgedeki uçtan uca kabul listesi: her ayar yalnızca panel uçlarından değişir. */
    public function test_admin_changes_every_area_from_the_panel_and_reverts_it(): void
    {
        Mail::fake();
        $form = Form::query()->sole();
        $about = $this->page('Hakkımızda', 'hakkimizda');
        $this->page('İletişim', 'iletisim', ['template' => 'contact', 'form_id' => $form->id]);
        $this->actingAs($this->admin(), 'twill_users');

        $steps = [
            'genel' => [['name' => 'Kıyı Ofisi', 'phone' => '+90 212 555 11 22'], 'Kıyı Ofisi'],
            'gorunum' => [['header' => 'header-mega', 'footer' => 'footer-contact', 'color-brand' => '#155a72', 'font_display' => 'bitter', 'title_size' => 'gosterisli', 'sticky_header' => true], '#155a72'],
            'menuler' => [['header' => [['id' => 1, 'page' => (string) $about->id, 'label' => ['tr' => 'Biz kimiz'], 'url' => null, 'child' => false, 'description' => []]]], 'Biz kimiz'],
            'seo' => [['title_pattern' => ['tr' => '{baslik}, {site}'], 'description' => ['tr' => 'Kıyıda çalışan bir ofis.']], 'Kıyıda çalışan bir ofis.'],
            'hizli-iletisim' => [['enabled' => true, 'phone_enabled' => true, 'label' => ['tr' => 'Bize ulaşın'], 'accessible_name' => []], 'Bize ulaşın'],
            'gizlilik' => [['link' => ['tr' => 'Çerez seçimlerim']], 'Çerez seçimlerim'],
        ];

        foreach ($steps as $section => [$values, $expected]) {
            $before = $this->get('/')->assertOk()->getContent();
            $this->assertStringNotContainsString($expected, $before, $section);

            $this->save($section, $values)->assertOk()->assertJsonPath('variant', 'success');
            $this->assertSame($before, $this->get('/')->getContent(), "$section taslağı siteye sızdı.");
            $this->get('/admin/onizleme')->assertOk()->assertSee($expected)->assertHeader('X-Robots-Tag');

            $this->publish($section)->assertSessionHasNoErrors();
            $this->get('/')->assertSee($expected);

            $this->post("/admin/ayarlar/$section/surum/1")->assertRedirect();
            $this->publish($section)->assertSessionHasNoErrors();
            $this->assertSame($before, $this->get('/')->getContent(), "$section geri alınınca eski hâline dönmedi.");

            $this->post("/admin/ayarlar/$section/surum/2")->assertRedirect();
            $this->publish($section)->assertSessionHasNoErrors();
            $this->get('/')->assertSee($expected);
        }

        $this->putJson("/admin/forms/$form->id", ['title' => $form->title, 'published' => true, 'recipients' => 'yeni@example.test', 'repeaters' => ['fields' => $form->fields]])->assertOk();
        $this->post("/form/$form->id", ['alan_1' => 'Derya', 'alan_2' => 'd@example.test', 'alan_3' => 'Merhaba, nasılsınız?'])->assertSessionHas('form_status');
        Mail::assertSent(FormMessage::class, fn (FormMessage $mail) => $mail->hasTo('yeni@example.test'));

        $this->assertGreaterThan(20, SettingLog::query()->count());
        $this->assertSame(['SUPERADMIN'], SettingLog::query()->where('action', 'yayin')->distinct()->pluck('user_name')->all());
    }

    /** Tarayıcıda yakalanan iki hata: aynı numaralı satırlar birbirine yazılıyor, [] olan çok dilli değer kayboluyordu. */
    public function test_repeater_rows_are_sent_to_the_form_with_unique_ids_and_every_locale(): void
    {
        $section = app(SectionRegistry::class)->find('gizlilik');
        $content = app(Settings::class)->live('gizlilik');
        $content['categories'][0]['basis'] = [];
        $section->form()->registerDynamicRepeaters();
        $fields = app(SettingSectionRepository::class)->formFields($section, $content);

        $ids = array_merge(...array_map(fn (array $rows) => array_column($rows, 'id'), array_values($fields['repeaters'])));
        $this->assertGreaterThan(5, count($ids));
        $this->assertSame($ids, array_unique($ids));

        $basis = collect($fields['repeaterFields']['categories'])->firstWhere('name', 'blocks['.$ids[0].'][basis]');
        $this->assertSame(['tr', 'en'], array_keys($basis['value']));
    }

    /** İlk düğme siteyi tek adımda değiştirir; engel veya ağır sonuç varsa yayın ekranı açılır. */
    public function test_save_and_publish_is_the_first_button_and_works_in_one_step(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $first = '{"name":"yayinla","text":"Kaydet ve yay\u0131nla"}';
        $this->get('/admin/ayarlar/genel')->assertSee('submitOptions: {"draft":['.$first, false);

        $this->save('genel', ['name' => 'Kıyı Ofisi'], type: 'yayinla')->assertOk()->assertJsonPath('variant', 'success')->assertJsonMissingPath('redirect');
        $this->assertNull(app(Settings::class)->draft('genel'));
        $this->get('/')->assertSee('Kıyı Ofisi');

        $this->save('gorunum', ['color-ink' => '#aaaaaa', 'color-paper' => '#ffffff'], type: 'yayinla')->assertOk()->assertJsonPath('redirect', url('/admin/ayarlar/gorunum/yayin'));
        $this->assertSame(1, app(Settings::class)->version('gorunum'));
        $this->get('/admin/ayarlar/gorunum/yayin')->assertSee('Taslak kaydedildi ama yayımlanmadı.')->assertSee('arasındaki kontrast 2,32:1');

        // Uyarı yayını durdurmaz; yayımlandıktan sonra bildirimde okunur ve her kaydedişte yinelenmez.
        $this->save('genel', ['maintenance' => true], type: 'yayinla')->assertJsonMissingPath('redirect')->assertJsonPath('variant', 'warning')->assertSee('ziyaret');
        $this->assertTrue(app(Settings::class)->live('genel')['maintenance']);
        $this->save('genel', ['name' => 'Kıyı'], type: 'yayinla')->assertJsonPath('variant', 'success');
        $this->assertSame('Kıyı', app(Settings::class)->live('genel')['name']);
    }

    public function test_save_and_publish_puts_draft_content_live_without_touching_the_switch(): void
    {
        $this->publishSettings('yetkiler', ['publisher_gorunum' => ['gor', 'duzenle'], 'publisher_icerik' => ['gor', 'duzenle']]);
        $page = $this->page('Taslak', 'taslak', ['published' => false]);
        $live = $this->page('Yayında', 'yayinda');
        $payload = ['title' => ['tr' => 'Yeni ad'], 'slug' => ['tr' => 'taslak'], 'template' => 'standard', 'published' => false, 'languages' => [['value' => 'tr', 'published' => true]], 'cmsSaveType' => 'yayinla'];

        $this->actingAs($this->editor(), 'twill_users');
        $this->putJson("/admin/pages/$page->id", $payload)->assertForbidden();
        $this->save('gorunum', ['header' => 'header-mega'], type: 'yayinla')->assertForbidden();
        $this->assertNull(app(Settings::class)->draft('gorunum'));
        $this->get('/admin/ayarlar/gorunum')->assertOk()->assertDontSee('"name":"yayinla"', false);
        $this->get("/admin/pages/$page->id/edit")->assertOk()->assertDontSee('"name":"yayinla"', false);

        $this->actingAs($this->admin(), 'twill_users');
        $text = '"text":"Kaydet ve yay\u0131nla"}';
        $this->get("/admin/pages/$live->id/edit")->assertSee('"draft":[{"name":"yayinla",'.$text, false)->assertSee('"update":[{"name":"update",'.$text, false);
        $this->get('/taslak')->assertNotFound();
        $this->putJson("/admin/pages/$page->id", ['title' => ['tr' => '']] + $payload)->assertUnprocessable();
        $this->assertFalse((bool) $page->refresh()->published);
        $this->putJson("/admin/pages/$page->id", $payload)->assertOk()->assertJsonPath('redirect', url("/admin/pages/$page->id/edit"));
        $this->get('/taslak')->assertOk()->assertSee('Yeni ad');
    }

    public function test_defaults_and_discard_only_touch_the_draft(): void
    {
        $this->publishSettings('genel', ['name' => 'Kıyı Ofisi']);
        $this->actingAs($this->admin(), 'twill_users');

        $this->post('/admin/ayarlar/genel/varsayilan')->assertRedirect();
        $this->assertNotNull(app(Settings::class)->draft('genel'));
        $this->get('/')->assertSee('Kıyı Ofisi');

        $this->post('/admin/ayarlar/genel/taslak-sil')->assertRedirect();
        $this->assertNull(app(Settings::class)->draft('genel'));
        $this->get('/')->assertSee('Kıyı Ofisi');
    }

    public function test_upgrade_never_overwrites_published_choices(): void
    {
        $this->publishSettings('gorunum', ['header' => 'header-mega', 'color-brand' => '#155a72']);
        DB::table('setting_sections')->where('key', 'yukari-don')->delete();

        // Yeni sürüm: yalnızca eksik bölüm varsayılanıyla dolar.
        $this->assertSame(['yukari-don'], app(Installer::class)->run());
        $this->assertSame('header-mega', app(Settings::class)->live('gorunum')['header']);
        $this->artisan('migrate')->assertSuccessful();
        $this->assertSame('#155a72', app(Settings::class)->live('gorunum')['color-brand']);
    }

    public function test_simultaneous_edit_is_refused_instead_of_overwritten(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $query = function () {
            preg_match('/acilis=(\d+\.[0-9a-f-]{36})/', $this->get('/admin/ayarlar/genel')->getContent(), $match);

            return ['acilis' => $match[1]];
        };
        [$first, $second] = [$query(), $query()];

        $this->save('genel', ['name' => 'Birinci'], $first)->assertOk()->assertJsonPath('variant', 'success');
        $this->save('genel', ['name' => 'Birinci düzeltme'], $first)->assertOk()->assertJsonPath('variant', 'success');
        $this->save('genel', ['name' => 'İkinci'], $second)->assertJsonPath('variant', 'error');
        $this->assertSame('Birinci düzeltme', app(Settings::class)->draft('genel')['name']);

        // Aynı kural içerik formlarında da geçerli.
        $page = Page::query()->first();
        $address = function () use ($page) {
            preg_match('/acilis=\d+\.[0-9a-f-]{36}/', $this->get("/admin/pages/$page->id/edit")->getContent(), $match);

            return "/admin/pages/$page->id?$match[0]";
        };
        [$first, $second] = [$address(), $address()];
        $payload = ['title' => ['tr' => 'Ana sayfa'], 'slug' => ['tr' => 'ana-sayfa'], 'template' => 'home', 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]]];
        $this->putJson($first, $payload)->assertOk()->assertJsonPath('variant', 'success');
        $this->putJson($second, ['title' => ['tr' => 'Ezen']] + $payload)->assertJsonPath('variant', 'error');
        $this->assertSame('Ana sayfa', $page->refresh()->title);
    }

    public function test_low_contrast_colors_can_be_drafted_but_not_published(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('gorunum', ['color-ink' => '#aaaaaa', 'color-paper' => '#ffffff'])->assertOk()->assertJsonPath('variant', 'warning');

        $this->get('/admin/ayarlar/gorunum/yayin')->assertSee('arasındaki kontrast 2,32:1');
        $this->publish('gorunum')->assertSessionHasErrors('yayin');
        $this->assertSame(1, app(Settings::class)->version('gorunum'));
        $this->save('gorunum', ['color-ink' => 'red;}body{display:none'])->assertUnprocessable();
    }

    public function test_server_keeps_the_scope_of_each_role(): void
    {
        $this->publishSettings('yetkiler', ['publisher_gorunum' => ['gor', 'duzenle'], 'publisher_icerik' => ['gor', 'duzenle']]);
        $page = $this->page('Yayında', 'yayinda');
        $draft = $this->page('Taslak', 'taslak', ['published' => false]);
        $this->actingAs($this->editor(), 'twill_users');

        $this->get('/admin/ayarlar/gorunum')->assertOk();
        $this->save('gorunum', ['header' => 'header-mega'])->assertOk();
        $this->publish('gorunum')->assertForbidden();
        $this->post('/admin/ayarlar/gorunum/surum/1')->assertForbidden();
        $this->get('/admin/ayarlar/genel')->assertForbidden();

        $payload = fn (string $title, string $slug, bool $published) => ['title' => ['tr' => $title], 'slug' => ['tr' => $slug], 'template' => 'standard', 'published' => $published, 'languages' => [['value' => 'tr', 'published' => true]]];
        $this->putJson("/admin/pages/$draft->id", $payload('Yeni ad', 'taslak', false))->assertOk();
        $this->putJson("/admin/pages/$draft->id", $payload('Yeni ad', 'taslak', true))->assertForbidden();
        $this->putJson("/admin/pages/$page->id", $payload('Ezildi', 'yayinda', true))->assertForbidden();
        $this->putJson("/admin/pages/$page->id", $payload('Öneri', 'yayinda', true) + ['cmsSaveType' => 'draft-revision'])->assertOk();
        $this->assertSame('Yayında', $page->refresh()->title);
        $this->assertStringContainsString('Öneri', json_encode(json_decode($page->revisions()->latest('id')->first()->payload), JSON_UNESCAPED_UNICODE));
        $this->putJson('/admin/pages/publish', ['id' => $draft->id, 'active' => false])->assertForbidden();
        $this->deleteJson("/admin/pages/$page->id")->assertForbidden();
    }

    public function test_editor_sees_only_allowed_blocks(): void
    {
        $this->publishSettings('icerik', ['editor_blocks' => ['app-richtext']]);
        $page = $this->page('Deneme', 'deneme', ['blocks' => [$this->block(1, 'calltoaction', ['title' => ['tr' => 'Eskiden kalan']])]]);
        $this->actingAs($this->editor(), 'twill_users');
        $payload = ['title' => ['tr' => 'Deneme'], 'slug' => ['tr' => 'deneme'], 'template' => 'standard', 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]]];

        $this->putJson("/admin/pages/$page->id", $payload + ['blocks' => [$this->textBlock(1, 'Serbest')]])->assertOk();
        $this->putJson("/admin/pages/$page->id", $payload + ['blocks' => [$this->block(2, 'hero', ['title' => ['tr' => 'X']])]])->assertUnprocessable();
    }

    public function test_last_administrator_cannot_be_locked_out(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'twill_users');
        $data = fn (array $fields) => $fields + ['name' => 'Yönetici', 'email' => $admin->email, 'role' => 'SUPERADMIN', 'published' => true];

        foreach ([
            fn () => $this->putJson("/admin/users/$admin->id", $data(['role' => 'PUBLISHER'])),
            fn () => $this->putJson("/admin/users/$admin->id", $data(['published' => false])),
            fn () => $this->putJson('/admin/users/publish', ['id' => $admin->id, 'active' => true]),
            fn () => $this->deleteJson("/admin/users/$admin->id"),
            fn () => $this->postJson('/admin/users/bulkDelete', ['ids' => (string) $admin->id]),
        ] as $attempt) {
            $attempt();
            $fresh = User::query()->find($admin->id);
            $this->assertNotNull($fresh);
            $this->assertTrue($fresh->isPublished());
            $this->assertContains($fresh->role, ['SUPERADMIN']);
        }
    }

    public function test_secrets_are_encrypted_masked_and_absent_from_logs_versions_and_exports(): void
    {
        $secret = 'cok-gizli-parola-4821';
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('eposta', ['provider' => 'smtp', 'smtp_host' => 'smtp.example.test', 'from_address' => 'site@example.test', 'smtp_password' => $secret])->assertOk();
        $this->publish('eposta')->assertSessionHasNoErrors();

        $stored = DB::table('setting_secrets')->sole();
        $this->assertSame($secret, Crypt::decryptString($stored->value));

        foreach (['setting_sections', 'setting_versions', 'setting_logs', 'setting_secrets'] as $table) {
            $this->assertStringNotContainsString($secret, json_encode(DB::table($table)->get()), $table);
        }

        foreach (['/admin/ayarlar/eposta', '/admin/ayarlar/eposta/yayin', '/admin/ayarlar/eposta/surum/2', '/admin/gecmis', '/admin/onizleme'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($secret);
        }

        $this->get('/admin/ayarlar/eposta')->assertSee('Kayıtlı değeri sil');
        // Boş gönderilen parola alanı kayıtlı değeri silmez.
        $this->save('eposta', ['from_name' => 'Kıyı'])->assertOk();
        $this->assertNotNull(app(Settings::class)->draft('eposta')['smtp_password']);

        $this->post('/admin/ayarlar/eposta/gizli/smtp_password/sil')->assertRedirect();
        $this->assertDatabaseCount('setting_secrets', 0);
        $this->get('/admin/ayarlar/eposta')->assertDontSee('Kayıtlı değeri sil');
    }

    public function test_test_mail_and_connection_checks_report_honestly(): void
    {
        Http::fake(['www.googletagmanager.com/gtag/*' => Http::response('ok'), 'www.googletagmanager.com/gtm.js*' => Http::response('', 404)]);
        $this->actingAs($this->admin(), 'twill_users');
        $this->draftSettings('entegrasyonlar', ['ga4_id' => 'G-ABCDEF1234', 'gtm_id' => 'GTM-ABCDEF']);

        $this->post('/admin/baglanti-sina/ga4')->assertSessionHas('durum');
        $this->post('/admin/baglanti-sina/gtm')->assertSessionHasErrors('sina');
        $this->post('/admin/baglanti-sina/meta')->assertSessionHasErrors('sina');
        $this->post('/admin/baglanti-sina/yok')->assertNotFound();
        $this->post('/admin/eposta-dene')->assertSessionHas('durum', 'Bu kurulum canlı değil; e-posta hazırlandı ama gönderilmedi.');
        Http::assertSentCount(2);
    }

    public function test_maintenance_mode_shows_the_message_to_visitors_only(): void
    {
        $this->publishSettings('genel', ['maintenance' => true, 'maintenance_title' => ['tr' => 'Birazdan döneceğiz']]);

        $this->get('/')->assertStatus(503)->assertSee('Birazdan döneceğiz')->assertHeader('Retry-After');
        $this->get('/admin/login')->assertOk();
        $this->actingAs($this->admin(), 'twill_users')->get('/')->assertOk();
    }

    public function test_language_and_seo_settings_reach_every_public_file(): void
    {
        $page = $this->page('Hakkımızda', 'hakkimizda', ['title' => ['tr' => 'Hakkımızda', 'en' => 'About'], 'slug' => ['tr' => 'hakkimizda', 'en' => 'about']], ['tr', 'en']);
        $this->get('/en/about')->assertOk();

        $this->publishSettings('genel', ['languages' => ['tr'], 'default_locale' => 'tr']);
        $this->get('/en/about')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/en/about');

        $this->publishSettings('genel', ['languages' => ['tr', 'en'], 'default_locale' => 'en']);
        $this->get('/about')->assertOk();
        $this->get('/tr/hakkimizda')->assertOk();

        $this->publishSettings('genel', ['default_locale' => 'tr']);
        $this->publishSettings('seo', ['indexable' => false, 'sitemap' => false]);
        $this->get('/hakkimizda')->assertSee('noindex');
        $this->get('/robots.txt')->assertDontSee('Sitemap');
        $this->get('/sitemap.xml')->assertNotFound();
        $this->assertSame('tr', $page->refresh()->translate('tr')->locale);
    }

    public function test_settings_of_one_site_never_reach_another(): void
    {
        $this->publishSettings('gorunum', ['header' => 'header-mega']);
        $this->publishSettings('genel', ['name' => 'Birinci kurum']);

        $this->useSite('ikinci', ['design' => ['header' => 'header-rail']]);
        $this->assertSame('header-rail', app(SiteDesign::class)->default(Family::Header));
        $this->get('/')->assertOk()->assertDontSee('Birinci kurum');
    }
}
