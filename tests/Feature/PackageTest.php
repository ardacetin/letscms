<?php

namespace Tests\Feature;

use App\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class PackageTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;
    use ManagesSettings;

    private function upload(string $json)
    {
        return $this->post('/admin/ayar-paketi/incele', ['paket' => UploadedFile::fake()->createWithContent('paket.json', $json)]);
    }

    public function test_package_moves_portable_settings_only_after_preview_and_approval(): void
    {
        $page = $this->page('Politika', 'politika');
        $this->publishSettings('gorunum', ['header' => 'header-mega', 'color-brand' => '#155a72']);
        $this->publishSettings('genel', ['name' => 'Birinci kurum', 'phone' => '+90 212 555 11 22', 'email' => 'birinci@example.test']);
        $this->publishSettings('gizlilik', ['policy_page' => (string) $page->id, 'layout' => 'kose']);
        $this->draftSettings('entegrasyonlar', ['ga4_id' => 'G-ABCDEF1234']);
        $admin = $this->admin();
        $json = $this->actingAs($admin, 'twill_users')->get('/admin/ayar-paketi/indir')->assertOk()->streamedContent();

        foreach (['Birinci kurum', '555 11 22', 'birinci@example.test', 'G-ABCDEF1234', 'policy_page', 'smtp', 'recipient', 'yetki'] as $private) {
            $this->assertFalse(str_contains($json, $private), $private);
        }

        $this->useSite('ikinci');
        $this->publishSettings('genel', ['name' => 'İkinci kurum']);
        $this->upload($json)->assertOk()->assertSee('Üst menü görünümü')->assertSee(config('designs.items.header-mega.name'));
        $this->assertSame([], app(Settings::class)->drafts());

        $this->post('/admin/ayar-paketi/uygula', ['bolumler' => ['gorunum']])->assertRedirect('/admin');
        $this->assertSame(['gorunum'], app(Settings::class)->drafts());
        $this->assertSame('header-mega', app(Settings::class)->draft('gorunum')['header']);
        $this->assertSame('header-inline', app(Settings::class)->live('gorunum')['header']);
        $this->assertSame('İkinci kurum', app(Settings::class)->live('genel')['name']);

        $this->post('/admin/ayar-paketi/uygula', ['bolumler' => ['gorunum']])->assertStatus(419);
    }

    public function test_foreign_or_harmful_package_is_refused_or_reduced(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $package = fn (array $sections, int $schema = 1) => json_encode(['tur' => 'site-ayar-paketi', 'sema' => $schema, 'bolumler' => $sections]);

        $this->upload('{"a":1}')->assertSessionHasErrors('paket');
        $this->upload($package([], 99))->assertSessionHasErrors('paket');

        $this->upload($package([
            'gorunum' => ['header' => 'header-mega', 'footer' => 'yok', 'color-ink' => 'red;}', 'css' => 'body{}'],
            'genel' => ['name' => 'Başka kurum'],
            'yetkiler' => ['publisher_genel' => ['gor', 'duzenle', 'yayimla']],
            'eposta' => ['smtp_password' => 1],
            'bilinmeyen' => ['x' => 1],
        ]))->assertOk()->assertSee('atlandı')->assertSee('geçerli değil')->assertDontSee('Başka kurum');

        $this->post('/admin/ayar-paketi/uygula', ['bolumler' => ['gorunum', 'genel', 'yetkiler', 'eposta']])->assertRedirect();
        $this->assertSame(['gorunum'], app(Settings::class)->drafts());
        $draft = app(Settings::class)->draft('gorunum');
        $this->assertSame(['header-mega', app(Settings::class)->live('gorunum')['footer']], [$draft['header'], $draft['footer']]);
        $this->assertArrayNotHasKey('css', $draft);
    }
}
