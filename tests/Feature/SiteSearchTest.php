<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Repositories\PageRepository;
use App\Search\SearchTerms;
use App\Settings\Package;
use App\Settings\Publisher;
use App\Settings\Sections\Integrations;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;
    use ManagesSettings;

    private function open(array $values = []): void
    {
        $this->publishSettings('entegrasyonlar', ['search_own' => true] + $values);
    }

    public function test_search_is_off_by_default_and_follows_draft_preview_publish_and_revert(): void
    {
        $this->page('Burs başvurusu', 'burs');
        $this->get('/arama?q=burs')->assertNotFound()->assertDontSee('role="search"', false);
        $this->get('/')->assertDontSee('/arama', false);

        $this->actingAs($this->admin(), 'twill_users');
        $this->save('entegrasyonlar', ['search_own' => true])->assertOk();
        $this->get('/arama?q=burs')->assertNotFound();
        $this->get('/admin/onizleme/arama?q=burs')->assertOk()->assertSee('Bulunan sonuç: 1');

        $this->publish('entegrasyonlar')->assertRedirect();
        $this->get('/arama?q=burs')->assertOk()->assertSee('<mark>Burs</mark> başvurusu', false);
        $this->get('/')->assertSee('href="/arama"', false);

        $this->publishSettings('entegrasyonlar', ['search_own' => false]);
        $this->get('/arama?q=burs')->assertNotFound();
    }

    public function test_only_public_content_is_found(): void
    {
        $this->open();
        $this->page('Açık fidan sayfası', 'acik');
        $this->article('Açık fidan haberi', 'acik-haber');
        $this->page('Taslak fidan', 'taslak', ['published' => false]);
        $this->page('Gizli fidan', 'gizli', ['noindex' => true]);
        $this->page('Kapalı dil fidan', 'kapali', [], []);
        $this->article('İleri tarihli fidan', 'ileri', ['publish_start_date' => now()->addDay()]);
        $deleted = $this->page('Silinen fidan', 'silinen');
        app(PageRepository::class)->delete($deleted->id);

        $this->get('/arama?q=fidan')->assertOk()->assertSee('Bulunan sonuç: 2')
            ->assertSee('href="/acik"', false)->assertSee('href="/haberler/acik-haber"', false)
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    /** İçerik değiştiğinde ayrı bir komut veya görev gerekmez. */
    public function test_edited_blocks_are_searchable_at_once(): void
    {
        $this->open();
        $page = $this->page('Atölye', 'atolye', ['blocks' => [$this->textBlock(1, 'Kil ve <strong>seramik</strong> dersleri')]]);
        $this->get('/arama?q=seramik')->assertSee('Kil ve <mark>seramik</mark> dersleri', false);
        $this->assertSame(1, DB::table('search_texts')->count());

        // Yalnızca blok değişir; kaydın kendi tarihi ilerlemeyebilir.
        app(PageRepository::class)->update($page->id, ['blocks' => [$this->textBlock(1, 'Ahşap dersleri')]]);
        $this->get('/arama?q=seramik')->assertSee('için sonuç bulunamadı');
        $this->get('/arama?q=ahsap')->assertSee('<mark>Ahşap</mark> dersleri', false);

        Page::query()->whereKey($page->id)->update(['published' => false]);
        $this->get('/arama?q=ahsap')->assertSee('için sonuç bulunamadı');
    }

    #[DataProvider('spellings')]
    public function test_turkish_letters_and_case_do_not_matter(string $text, string $query): void
    {
        $this->open();
        $this->page($text, 'kayit');
        $this->get('/arama?q='.urlencode($query))->assertSee('Bulunan sonuç: 1');
    }

    public static function spellings(): array
    {
        return [
            'noktalı büyük harf' => ['İzmir şubesi', 'izmir'],
            'noktasız harf' => ['Isparta ılıcası', 'ISPARTA ilica'],
            'işaretsiz yazım' => ['Çığ güvenliği', 'cig guvenligi'],
            'ayrık işaret' => ['Öğrenci', "o\u{308}g\u{306}renci"],
            'iki sözcük, farklı sıra' => ['Yaz okulu kaydı', 'okulu yaz'],
        ];
    }

    public function test_title_matches_come_first_and_results_are_paged(): void
    {
        $this->open();
        $this->page('Nehir', 'nehir');

        foreach (range(1, 11) as $i) {
            $this->article("Haber $i", "haber-$i", ['summary' => ['tr' => 'Metinde nehir geçer']]);
        }

        $this->get('/arama?q=nehir')->assertSee('Bulunan sonuç: 12')->assertSeeInOrder(['href="/nehir"', 'Haber'], false)->assertSee('/arama?q=nehir&amp;page=2', false);
        $this->get('/arama?q=nehir&page=2')->assertOk()->assertDontSee('href="/nehir"', false)->assertSee('Önceki sonuçlar');
        $this->get('/arama?q=nehir&page=3')->assertNotFound();
    }

    public function test_every_language_has_its_own_address_and_content(): void
    {
        $this->open();
        $fields = ['title' => ['tr' => 'Bahar şenliği', 'en' => 'Spring festival'], 'slug' => ['tr' => 'senlik', 'en' => 'festival']];
        $this->page('', '', $fields, ['tr', 'en']);

        $this->get('/en/search?q=festival')->assertOk()->assertSee('Results found: 1')->assertSee('href="/en/festival"', false);
        $this->get('/en/search?q=senligi')->assertSee('No results for');
        $this->get('/arama?q=festival')->assertSee('için sonuç bulunamadı');
        $this->get('/search')->assertNotFound();
    }

    public function test_hostile_input_is_harmless(): void
    {
        $this->open();
        $this->page('Yüzde 100 pamuk & <keten>', 'pamuk', ['summary' => ['tr' => '<script>alert(1)</script> pamuk']]);

        $this->get('/arama?q='.urlencode('"><script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
        $this->get('/arama?q=pamuk')->assertDontSee('<script>alert(1)', false)->assertSee('&amp; &lt;keten&gt;', false);

        foreach (['%', '_', "'", '\\', 'a', '   ', "\xff\xfe"] as $query) {
            $this->get('/arama?q='.rawurlencode($query))->assertOk()->assertDontSee('Bulunan sonuç');
        }

        $this->get('/arama?q[]=x&page[]=2')->assertOk();
        $this->assertCount(8, SearchTerms::from('bir2 iki uc dort bes alti yedi sekiz dokuz on')->words);
    }

    public function test_requests_are_limited_and_queries_are_not_stored(): void
    {
        $this->open();

        foreach (range(1, 40) as $i) {
            $this->get('/arama?q=cokozelsorgu')->assertOk();
        }

        $this->get('/arama?q=cokozelsorgu')->assertTooManyRequests();
        $this->get('/arama')->assertOk();
        $this->assertSame(0, DB::table('search_texts')->where('body', 'like', '%cokozelsorgu%')->count());
        $this->assertStringNotContainsString('cokozelsorgu', is_file($log = storage_path('logs/laravel.log')) ? (string) file_get_contents($log) : '');
    }

    /** Yükseltilen kurulum dış arama servisini kullanmayı sürdürür. */
    public function test_external_search_keeps_working_until_own_search_is_opened(): void
    {
        $this->publishSettings('entegrasyonlar', ['search_action' => 'https://arama.example.com']);
        $this->publishSettings('gorunum', ['header' => 'header-search']);
        $this->get('/')->assertSee('action="https://arama.example.com"', false)->assertDontSee('/arama"', false);

        $this->open();
        $this->get('/')->assertSee('action="/arama"', false)->assertDontSee('arama.example.com');
        $this->publishSettings('entegrasyonlar', ['search_own' => false]);
        $this->get('/')->assertSee('action="https://arama.example.com"', false);
    }

    public function test_header_link_can_be_hidden(): void
    {
        $this->page('Ana sayfa', 'ana', ['template' => 'home']);
        $this->open();
        $this->get('/')->assertOk()->assertSee('href="/arama"', false)->assertSee('id="menu-arama"', false);
        $this->open(['search_link' => false]);
        $this->get('/')->assertOk()->assertDontSee('/arama', false);
        $this->get('/arama')->assertOk();
    }

    public function test_missing_pages_offer_the_search(): void
    {
        $this->get('/yok')->assertNotFound()->assertDontSee('type="search"', false);
        $this->open(['search_link' => false]);
        $this->get('/yok')->assertNotFound()->assertSee('action="/arama"', false);
    }

    /** Sonuç adresi var olan bir sayfanın yerini sessizce almaz. */
    public function test_address_conflicts_are_reported(): void
    {
        $page = $this->page('Arama kurtarma', 'arama');
        $this->draftSettings('entegrasyonlar', ['search_own' => true]);
        $this->assertStringContainsString('Arama kurtarma (/arama)', app(Publisher::class)->problems(['entegrasyonlar'])[0]->message);

        app(PageRepository::class)->update($page->id, ['slug' => ['tr' => 'arama-kurtarma']]);
        $this->assertSame([], app(Publisher::class)->problems(['entegrasyonlar']));
        app(Publisher::class)->publish(['entegrasyonlar']);

        $this->actingAs($this->admin(), 'twill_users');
        $this->postJson('/admin/pages', ['title' => ['tr' => 'Arama'], 'slug' => ['tr' => 'arama'], 'published' => false, 'languages' => [['value' => 'tr', 'published' => true]]])->assertUnprocessable()->assertJsonFragment(['slug.tr' => ['Bu adres sistem tarafından kullanılıyor. Başka bir adres yazın.']]);
    }

    public function test_only_integration_managers_can_change_it_and_the_choice_travels_in_the_package(): void
    {
        $this->actingAs($this->editor(), 'twill_users');
        $this->get('/admin/ayarlar/entegrasyonlar')->assertForbidden();
        $this->save('entegrasyonlar', ['search_own' => true])->assertForbidden();
        $this->assertFalse(app(Integrations::class)->complete(null)['search_own']);

        $this->open();
        $this->assertStringContainsString('"search_own":true', str_replace(' ', '', json_encode(app(Package::class)->export())));
    }
}
