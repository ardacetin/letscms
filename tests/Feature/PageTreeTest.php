<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Repositories\PageRepository;
use Illuminate\Testing\TestResponse;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Alt sayfalar: adres, eski adresler, sayfa yolu ve panel kuralları. */
class PageTreeTest extends TestCase
{
    use MakesContent, ManagesSettings;

    private function child(string $title, string $slug, ?Page $parent, array $fields = [], array $languages = ['tr']): Page
    {
        return $this->page($title, $slug, ['parent_id' => $parent?->id] + $fields, $languages);
    }

    /** Twill formunun gönderdiği: "parent_id" her zaman sayfanın eski değeridir, seçim "ust_sayfa" alanındadır. */
    private function send(Page $page, array $data): TestResponse
    {
        return $this->putJson("/admin/pages/$page->id", $data + [
            'title' => ['tr' => $page->title], 'slug' => ['tr' => $page->getSlug('tr')], 'template' => $page->template, 'published' => true,
            'parent_id' => $page->parent_id ?? 0, 'ust_sayfa' => $page->parent_id ?? '', 'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => [],
        ]);
    }

    public function test_address_follows_the_parents_and_old_addresses_redirect_once(): void
    {
        $about = $this->page('Kurumsal', 'kurumsal');
        $team = $this->page('Ekibimiz', 'ekibimiz');
        $board = $this->child('Kurul', 'kurul', $team);
        $this->get('/ekibimiz')->assertOk();
        $this->get('/ekibimiz/kurul')->assertOk();

        $this->actingAs($this->admin(), 'twill_users');
        $this->send($team, ['ust_sayfa' => $about->id])->assertOk()->assertJsonMissingValidationErrors();

        $this->get('/kurumsal/ekibimiz/kurul?a=1')->assertOk()->assertSee('Kurul');
        $this->get('/ekibimiz')->assertStatus(301)->assertRedirect('/kurumsal/ekibimiz');
        $this->get('/ekibimiz/kurul?a=1')->assertStatus(301)->assertRedirect('/kurumsal/ekibimiz/kurul?a=1');

        // Üst sayfanın adresi değişince altındakiler de tek adımda yeni adrese gider.
        $this->send($about, ['slug' => ['tr' => 'hakkimizda']])->assertOk();
        $this->get('/kurumsal/ekibimiz/kurul')->assertStatus(301)->assertRedirect('/hakkimizda/ekibimiz/kurul');
        $this->get('/hakkimizda/ekibimiz/kurul')->assertOk();

        foreach (['/yok/ekibimiz', '/hakkimizda/yok', '/hakkimizda/ekibimiz/kurul/ekibimiz/kurul', '/haberler/ekibimiz-yok'] as $missing) {
            $this->get($missing)->assertNotFound();
        }
    }

    public function test_path_menu_sitemap_and_search_use_the_full_address(): void
    {
        $about = $this->page('Kurumsal', 'kurumsal');
        $team = $this->child('Ekibimiz', 'ekibimiz', $about);
        $this->child('Danışma kurulu', 'kurul', $team, ['blocks' => [$this->textBlock(1, 'Zeytin ağacı')]]);
        $this->publishSettings('menuler', ['header' => [['page' => (string) $about->id, 'label' => ['tr' => '']], ['page' => (string) $team->id, 'label' => ['tr' => ''], 'child' => true]]]);
        $this->publishSettings('entegrasyonlar', ['search_own' => true]);

        $html = $this->get('/kurumsal/ekibimiz/kurul')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<nav aria-label="Sayfa yolu".*href="/kurumsal"[^>]*>Kurumsal</a>.*href="/kurumsal/ekibimiz"[^>]*>Ekibimiz</a>.*aria-current="page">Danışma kurulu</li>~s', $html);
        $this->assertStringContainsString('"position":3,"name":"Ekibimiz","item":"'.config('app.url').'/kurumsal/ekibimiz"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.config('app.url').'/kurumsal/ekibimiz/kurul">', $html);
        $this->get('/kurumsal')->assertDontSee('Sayfa yolu')->assertSee('href="/kurumsal/ekibimiz"', false);
        $this->get('/sitemap.xml')->assertSee('/kurumsal/ekibimiz/kurul</loc>', false);
        $this->get('/arama?q=zeytin')->assertSee('href="/kurumsal/ekibimiz/kurul"', false);
    }

    public function test_unpublished_or_untranslated_parent_does_not_break_the_child(): void
    {
        $about = $this->child('Kurumsal', 'kurumsal', null);
        $this->child('Ekibimiz', 'ekibimiz', $about, ['title' => ['tr' => 'Ekibimiz', 'en' => 'Our team'], 'slug' => ['tr' => 'ekibimiz', 'en' => 'team']], ['tr', 'en']);

        $this->get('/en/team')->assertOk()->assertDontSee('aria-label="Breadcrumb"', false)->assertSee('hreflang="tr" href="'.config('app.url').'/kurumsal/ekibimiz"', false);
        app(PageRepository::class)->updateBasic($about->id, ['published' => false]);
        $this->get('/kurumsal')->assertNotFound();
        $this->get('/kurumsal/ekibimiz')->assertOk()->assertDontSee('Sayfa yolu');
    }

    public function test_draft_changes_nothing_until_it_is_published(): void
    {
        $about = $this->page('Kurumsal', 'kurumsal');
        $team = $this->page('Ekibimiz', 'ekibimiz');
        $this->actingAs($this->admin(), 'twill_users');

        $this->send($team, ['ust_sayfa' => $about->id, 'cmsSaveType' => 'draft-revision'])->assertOk();
        $this->get('/ekibimiz')->assertOk();
        $this->send($team, ['ust_sayfa' => $about->id])->assertOk();
        $this->get('/kurumsal/ekibimiz')->assertOk();
        $this->send($team->fresh(), ['ust_sayfa' => null])->assertOk();
        $this->get('/ekibimiz')->assertOk();
        $this->get('/kurumsal/ekibimiz')->assertRedirect('/ekibimiz');
    }

    public function test_impossible_parents_are_refused(): void
    {
        $home = Page::query()->where('template', 'home')->first() ?? $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $news = $this->page('Haberler', 'haberler', ['template' => 'news']);
        $a = $this->page('A', 'a');
        $b = $this->child('B', 'b', $a);
        $c = $this->child('C', 'c', $b);
        $free = $this->page('Serbest', 'serbest');
        $this->actingAs($this->admin(), 'twill_users');

        foreach ([[$a, $a->id], [$a, $c->id], [$free, $c->id], [$a, $free->id], [$free, $home->id], [$free, $news->id], [$free, 99999]] as [$page, $parent]) {
            $this->assertSame([], array_diff(['ust_sayfa'], array_keys($this->send($page, ['ust_sayfa' => $parent])->assertUnprocessable()->json())), "$page->title > $parent");
        }

        $this->send($c, ['ust_sayfa' => $free->id])->assertOk();
        // Alt sayfası olan sayfa haber listesine dönüşemez; alt sayfası olmayan dönüşünce ana düzeye çıkar.
        $news->forceDelete();
        $this->send($a, ['template' => 'news'])->assertUnprocessable()->assertJsonStructure(['template']);
        $this->send($b->fresh(), ['template' => 'news'])->assertOk();
        $this->assertNull($b->fresh()->parent_id);
    }

    public function test_page_with_children_cannot_be_deleted(): void
    {
        $about = $this->page('Kurumsal', 'kurumsal');
        $team = $this->child('Ekibimiz', 'ekibimiz', $about);
        $this->actingAs($this->admin(), 'twill_users');

        $this->deleteJson("/admin/pages/$about->id");
        $this->postJson('/admin/pages/bulkDelete', ['ids' => (string) $about->id]);
        $this->assertNotNull(Page::query()->find($about->id));

        $this->deleteJson("/admin/pages/$team->id")->assertOk();
        $this->deleteJson("/admin/pages/$about->id")->assertOk();
        $this->assertNull(Page::query()->find($about->id));

        // Üst sayfası çöpte kalan sayfa geri gelince ana düzeyde açılır.
        $this->putJson('/admin/pages/restore', ['id' => $team->id])->assertOk();
        app(PageRepository::class)->updateBasic($team->id, ['published' => true]);
        $this->get('/ekibimiz')->assertOk();
    }

    public function test_panel_offers_valid_parents_and_shows_the_address(): void
    {
        $about = $this->page('Kurumsal & Biz', 'kurumsal');
        $team = $this->child('Ekibimiz', 'ekibimiz', $about);
        $this->actingAs($this->editor(), 'twill_users');

        $html = $this->get("/admin/pages/$team->id/edit")->assertOk()->getContent();
        $this->assertStringContainsString('Üst sayfa', $html);
        $this->assertStringContainsString('kurumsal', html_entity_decode($html));
        $this->assertEqualsCanonicalizing(['', 'Kurumsal &amp; Biz'], array_column($this->getJson('/admin/pages')->assertOk()->json('tableData'), 'parent_id'));

        // Oturumsuz istek reddedilir.
        auth('twill_users')->logout();
        $this->putJson("/admin/pages/$team->id", ['parent_id' => null])->assertUnauthorized();
        $this->assertSame($about->id, $team->fresh()->parent_id);
    }
}
