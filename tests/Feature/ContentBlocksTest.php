<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\RichTextTable;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Tablo, sütun, alıntı ve akordeon blokları. */
class ContentBlocksTest extends TestCase
{
    use MakesContent, ManagesSettings;

    /** @param list<array<string, mixed>> $rows */
    private function show(string $type, array $content, ?string $repeater = null, array $rows = []): Page
    {
        $block = $this->block(1, $type, $content);
        $block['blocks'] = $repeater === null ? [] : [$repeater => array_map(
            fn (array $row, int $i) => ['id' => 1_700_000_000_100 + $i, 'type' => 'dynamic-repeater-'.$repeater, 'editor_name' => 'default', 'content' => $row, 'medias' => [], 'browsers' => [], 'blocks' => []],
            $rows, array_keys($rows),
        )];

        return $this->page('Sayfa', 'sayfa', ['blocks' => [$block]]);
    }

    /** Tiptap'in ürettiği biçim. */
    private function table(array $rows): string
    {
        $html = '';

        foreach ($rows as $i => $cells) {
            $tag = $i === 0 ? 'th' : 'td';
            $html .= '<tr>'.implode('', array_map(fn (string $cell) => "<$tag colspan=\"1\" rowspan=\"1\"><p>$cell</p></$tag>", $cells)).'</tr>';
        }

        return "<table style=\"min-width: 75px\"><colgroup><col></colgroup><tbody>$html</tbody></table><p></p>";
    }

    public function test_table_is_accessible_and_scrolls_in_its_own_area(): void
    {
        $this->show('table', [
            'title' => ['tr' => 'Ücretler'], 'row_headers' => true, 'note' => ['tr' => 'KDV hariçtir.'],
            'table' => ['tr' => $this->table([['Paket', 'Süre', 'Ücret', ''], ['Başlangıç', '2 hafta', '4.500 TL', ''], ['Kurumsal', '<strong>5</strong> hafta', '12.750,50 TL', ''], ['', '', '', '']])],
        ]);

        $html = $this->get('/sayfa')->assertOk()->assertSee('KDV hariçtir.')->getContent();
        $table = substr($html, strpos($html, '<div class="table-scroll"'));
        $table = substr($table, 0, strpos($table, '</div>') + 6);

        $this->assertSame('<div class="table-scroll" role="region" tabindex="0" aria-label="Ücretler"><table>'
            .'<thead><tr><th scope="col">Paket</th><th scope="col">Süre</th><th scope="col" class="number">Ücret</th></tr></thead>'
            .'<tbody><tr><th scope="row">Başlangıç</th><td>2 hafta</td><td class="number">4.500 TL</td></tr>'
            .'<tr><th scope="row">Kurumsal</th><td><strong>5</strong> hafta</td><td class="number">12.750,50 TL</td></tr></tbody></table></div>', $table);
    }

    public function test_table_drops_unsafe_markup_and_keeps_merged_cells(): void
    {
        $html = (string) RichTextTable::render('<p>Giriş</p><table onclick="x()"><tr><td colspan="2" style="color:red"><img src=x onerror=alert(1)><a href="javascript:alert(1)">Birleşik</a><script>alert(1)</script></td></tr><tr><td>1</td><td>2<br>3</td></tr></table>', '"><script>', columnHeaders: false);

        $this->assertStringContainsString('<p>Giriş</p>', $html);
        $this->assertStringContainsString('colspan="2"', $html);
        $this->assertStringContainsString('2<br>3', $html);
        // Tırnak kaçırıldığı için ad, özniteliğin dışına çıkamaz.
        $this->assertStringContainsString('aria-label="&quot;>', $html);

        foreach (['onclick', 'onerror', 'javascript:', '<img', 'style=', 'alert(1)</script>'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $html);
        }

        $this->assertSame('', (string) RichTextTable::render('<table><tr><td><p></p></td></tr></table><p></p>', ''));
        $this->assertSame('', (string) RichTextTable::render(null, ''));
    }

    public function test_columns_show_side_by_side_and_skip_empty_ones(): void
    {
        $this->show('columns', ['title' => ['tr' => 'Nasıl çalışıyoruz?']], 'columns', [
            ['title' => ['tr' => 'Dinleme'], 'text' => ['tr' => '<p>İlk hafta <strong>konuşuruz</strong>.</p><script>alert(1)</script>']],
            ['title' => ['tr' => ''], 'text' => ['tr' => '<p>Başlıksız sütun</p>']],
            ['title' => ['tr' => ''], 'text' => ['tr' => '<p></p>']],
        ]);

        $html = $this->get('/sayfa')->assertOk()->assertSee('<strong>konuşuruz</strong>', false)->assertSee('Başlıksız sütun')->assertDontSee('alert(1)')->getContent();
        $this->assertSame(2, substr_count($html, '<div class="min-w-0">'));
        $this->assertMatchesRegularExpression('~<h3[^>]*>Dinleme</h3>~', $html);
    }

    public function test_quote_names_its_source(): void
    {
        $this->show('quote', [], 'quotes', [
            ['text' => ['tr' => "Birinci satır\nikinci satır"], 'name' => 'Örnek Kişi', 'role' => ['tr' => 'Müdür']],
            ['text' => ['tr' => ''], 'name' => 'Sözü olmayan'],
        ]);

        $html = $this->get('/sayfa')->assertOk()->assertDontSee('Sözü olmayan')->getContent();
        $this->assertMatchesRegularExpression('~<figure[^>]*>\s*<blockquote class="type-heading[^>]*>Birinci satır\nikinci satır</blockquote>\s*<figcaption.*Örnek Kişi.*Müdür~s', $html);
    }

    public function test_accordion_works_without_script_and_is_searchable(): void
    {
        $this->publishSettings('entegrasyonlar', ['search_own' => true]);
        $this->show('accordion', ['title' => ['tr' => 'Sık sorulanlar']], 'rows', [
            ['title' => ['tr' => 'Taşınır mı?'], 'text' => ['tr' => '<p>Evet, tamamı taşınır.</p>']],
            ['title' => ['tr' => 'Yanıtsız'], 'text' => ['tr' => '']],
        ]);

        $html = $this->get('/sayfa')->assertOk()->assertDontSee('Yanıtsız')->getContent();
        $this->assertMatchesRegularExpression('~<details[^>]*>\s*<summary[^>]*>\s*<h3[^>]*>Taşınır mı\?</h3>.*</summary>\s*<div[^>]*><p>Evet, tamamı taşınır\.</p></div>\s*</details>~s', $html);
        $this->get('/arama?q=tamamı')->assertOk()->assertSee('Sayfa');
    }

    public function test_texts_follow_the_language(): void
    {
        $block = $this->block(1, 'table', ['title' => ['tr' => 'Ücretler', 'en' => ''], 'table' => ['tr' => $this->table([['A'], ['Bir']]), 'en' => $this->table([['A'], ['One']])]]);
        $this->page('Sayfa', 'sayfa', ['title' => ['tr' => 'Sayfa', 'en' => 'Page'], 'slug' => ['tr' => 'sayfa', 'en' => 'page'], 'blocks' => [$block]], ['tr', 'en']);

        $this->get('/en/page')->assertOk()->assertSee('One')->assertDontSee('>Bir<', false)->assertSee('aria-label="Table"', false);
    }

    public function test_editor_adds_the_blocks_only_when_allowed(): void
    {
        $page = $this->page('Sayfa', 'sayfa');
        $this->publishSettings('icerik', ['editor_blocks' => ['app-table']]);
        $this->actingAs($this->editor(), 'twill_users');
        $send = fn (string $type) => $this->putJson("/admin/pages/$page->id", [
            'title' => ['tr' => 'Sayfa'], 'slug' => ['tr' => 'sayfa'], 'template' => 'standard', 'published' => true,
            'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => [$this->block(1, $type, [])],
        ]);

        $send('table')->assertOk();
        $send('columns')->assertUnprocessable();
        $send('quote')->assertUnprocessable();
        $send('accordion')->assertUnprocessable();
    }
}
