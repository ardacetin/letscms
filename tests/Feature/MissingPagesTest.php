<?php

namespace Tests\Feature;

use App\Models\MissingPage;
use App\Models\Redirect;
use App\Support\MissingPages;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Bulunamayan adreslerin kaydı, yönlendirilmesi ve kapatılması. */
class MissingPagesTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const SCREEN = '/admin/bulunamayan-sayfalar';

    public function test_missing_address_is_counted_without_personal_data(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');

        $this->get('/eski-sayfa?eposta=ali@example.test', ['Referer' => 'http://localhost/hakkimizda?gizli=1'])->assertNotFound();
        $this->get('/eski-sayfa')->assertNotFound();
        $this->get('/baska', ['Referer' => 'https://www.arama.example/ara?q=gizli'])->assertNotFound();
        $this->get('/hakkimizda')->assertOk();

        // Açık arayan taramalar ve sistem yolları listeyi doldurmaz.
        foreach (['/wp-login.php', '/.env', '/wp-admin/setup', '/yedek.sql', '/admin-yok/../x', '/storage/yok.jpg'] as $noise) {
            $this->get($noise);
        }

        $this->assertSame(['/baska', '/eski-sayfa'], MissingPage::query()->orderBy('path')->pluck('path')->all());
        $entry = MissingPage::query()->where('path', '/eski-sayfa')->sole();
        $this->assertSame([2, '/hakkimizda'], [$entry->hits, $entry->referrer]);
        $this->assertSame('www.arama.example', MissingPage::query()->where('path', '/baska')->value('referrer'));
        $this->assertStringNotContainsString('gizli', MissingPage::query()->get()->toJson());
        $this->assertStringNotContainsString('ali@', MissingPage::query()->get()->toJson());
    }

    public function test_row_becomes_a_redirect(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->get('/eski')->assertNotFound();
        $id = MissingPage::query()->sole()->id;
        $this->actingAs($this->admin(), 'twill_users');
        $this->get(self::SCREEN)->assertOk()->assertSee('/eski')->assertSee('<option value="/hakkimizda">Hakkımızda</option>', false);

        foreach (['https://kotu.example', '/admin/users', '/eski', ''] as $target) {
            $this->post(self::SCREEN."/$id/yonlendir", ['hedef' => $target])->assertSessionHasErrors('to_path');
        }

        $this->post(self::SCREEN."/$id/yonlendir", ['hedef' => 'hakkimizda/'])->assertSessionHasNoErrors()->assertSessionHas('durum');
        $this->assertDatabaseHas('redirects', ['from_path' => '/eski', 'to_path' => '/hakkimizda', 'published' => true]);
        $this->assertDatabaseCount('missing_pages', 0);
        $this->get('/eski')->assertStatus(301)->assertRedirect('/hakkimizda');
        $this->get('/admin/gecmis')->assertSee('/eski');
    }

    public function test_recording_can_be_turned_off_and_the_list_cleared(): void
    {
        $this->get('/bir')->assertNotFound();
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('seo', ['missing_pages' => false])->assertOk();
        $this->get('/iki')->assertNotFound();
        $this->assertDatabaseCount('missing_pages', 2);

        $this->publishSettings('seo', ['missing_pages' => false]);
        $this->get('/uc')->assertNotFound();
        $this->get('/bir')->assertNotFound();
        $this->assertDatabaseCount('missing_pages', 2);
        $this->assertSame(1, MissingPage::query()->where('path', '/bir')->value('hits'));
        $this->get(self::SCREEN)->assertOk()->assertSee('Kayıt kapalı');

        $this->delete(self::SCREEN.'/'.MissingPage::query()->where('path', '/bir')->value('id'))->assertRedirect();
        $this->assertDatabaseCount('missing_pages', 1);
        $this->delete(self::SCREEN)->assertRedirect();
        $this->assertDatabaseCount('missing_pages', 0);
    }

    public function test_list_stays_small(): void
    {
        $row = fn (string $path, int $hits, int $days) => ['path' => $path, 'hits' => $hits, 'first_seen_at' => now()->subDays($days), 'last_seen_at' => now()->subDays($days)];
        MissingPage::query()->insert([$row('/unutulan', 50, MissingPages::DAYS + 1), ...array_map(fn (int $i) => $row("/dolu-$i", $i, 1), range(1, MissingPages::LIMIT))]);

        $this->get('/yeni')->assertNotFound();

        $this->assertSame(MissingPages::LIMIT, MissingPage::query()->count());
        $this->assertDatabaseMissing('missing_pages', ['path' => '/unutulan']);
        $this->assertDatabaseMissing('missing_pages', ['path' => '/dolu-1']);
        $this->assertDatabaseHas('missing_pages', ['path' => '/yeni']);
    }

    public function test_one_visitor_cannot_flood_the_list(): void
    {
        foreach (range(1, 40) as $i) {
            $this->get("/tarama-$i")->assertNotFound();
        }

        $this->assertDatabaseCount('missing_pages', 30);
    }

    public function test_editor_cannot_open_or_change_the_list(): void
    {
        $this->get('/eski')->assertNotFound();
        $id = MissingPage::query()->sole()->id;
        $this->actingAs($this->editor(), 'twill_users');

        $this->get(self::SCREEN)->assertForbidden();
        $this->post(self::SCREEN."/$id/yonlendir", ['hedef' => '/'])->assertForbidden();
        $this->delete(self::SCREEN."/$id")->assertForbidden();
        $this->delete(self::SCREEN)->assertForbidden();
        $this->assertDatabaseCount('missing_pages', 1);
        $this->assertSame(0, Redirect::query()->count());
    }
}
