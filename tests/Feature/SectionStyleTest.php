<?php

namespace Tests\Feature;

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Media;
use App\Models\Page;
use App\Repositories\PageRepository;
use App\WordPress\Translations;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\MakesContent;
use Tests\TestCase;

/** Bölüm zemini, sütun genişliği, tek görsel ve düğme blokları: panelden gelen değerin sitedeki karşılığı. */
class SectionStyleTest extends TestCase
{
    use MakesContent;

    private const META = ['default' => ['altText' => null, 'caption' => null, 'video' => null], 'custom' => ['altText' => null, 'caption' => null, 'video' => null]];

    private function row(int $id, string $name, array $content, ?Media $media = null, string $role = ''): array
    {
        $crop = fn (string $name, int $height) => ['name' => $name, 'x' => 0, 'y' => 0, 'width' => 1200, 'height' => $height];

        return ['type' => 'dynamic-repeater-'.$name, 'medias' => $media === null ? [] : [$role => [['id' => $media->id, 'crops' => ['default' => $crop('default', 900), 'dogal' => $crop('dogal', 400)], 'metadatas' => self::META]]]] + $this->block($id, $name, $content);
    }

    private function media(): Media
    {
        return Media::query()->create(['uuid' => Str::uuid().'/foto.jpg', 'filename' => 'foto.jpg', 'alt_text' => 'Foto', 'width' => 1200, 'height' => 900]);
    }

    private function show(array $blocks, array $fields = [], array $languages = ['tr']): Page
    {
        TwillBlocks::discoverDynamicRepeaters(TwillBlocks::getBlocks());

        return $this->page('Deneme', 'deneme', ['blocks' => $blocks] + $fields, $languages);
    }

    public function test_sections_take_a_readable_ground_and_bad_colours_are_refused(): void
    {
        $this->show([
            $this->block(1, 'richtext', ['text' => ['tr' => '<p>Koyu zemin</p>'], 'ground' => 'custom', 'ground_color' => '#0B3D2E']),
            $this->block(2, 'richtext', ['text' => ['tr' => '<p>Açık zemin</p>'], 'ground' => 'custom', 'ground_color' => '#ffe08a', 'attached' => true]),
            $this->block(4, 'richtext', ['text' => ['tr' => '<p>Marka zemini</p>'], 'ground' => 'brand']),
        ]);

        $this->get('/deneme')->assertOk()->assertSee('--ground: #0b3d2e; --ground-ink: #ffffff', false)->assertSee('--ground: #ffe08a; --ground-ink: #14181c', false)
            ->assertSee('ground-brand', false)->assertSee('section-attached', false);

        $this->expectException(ValidationException::class);
        $this->page('Bozuk', 'bozuk', ['blocks' => [$this->block(9, 'richtext', ['ground' => 'custom', 'ground_color' => 'red;--x:1'])]]);
    }

    public function test_columns_keep_their_own_widths_pictures_boxes_and_videos(): void
    {
        $media = $this->media();
        $this->show([
            ['blocks' => ['columns' => [
                $this->row(11, 'columns', ['title' => ['tr' => 'Dar'], 'width' => '4'], $media, 'column_image'),
                $this->row(12, 'columns', ['text' => ['tr' => '<p>Geniş</p>'], 'width' => '8', 'link_label' => ['tr' => 'Ayrıntı'], 'link_url' => ['tr' => '/iletisim']]),
            ]]] + $this->block(1, 'columns', ['look' => 'dogal']),
            ['blocks' => ['columns' => [
                $this->row(21, 'columns', ['title' => ['tr' => 'Kutu'], 'link_url' => ['tr' => 'javascript:alert(1)'], 'width' => '99']),
                $this->row(22, 'columns', ['video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']),
            ]]] + $this->block(2, 'columns', ['look' => 'kutu', 'box_color' => '#ec6f01']),
        ]);

        $this->get('/deneme')->assertOk()->assertSee('--span: 4', false)->assertSee('--span: 8', false)->assertSee('max-width: min(100%, 1200px)', false)->assertSee('height="400"', false)
            ->assertSee('href="/iletisim"', false)->assertSee('--box: #ec6f01; --box-ink: #14181c', false)->assertDontSee('javascript:', false)->assertDontSee('--span: 99', false)
            // Açılmamış servis gömülmez; video bağlantıyla açılır.
            ->assertSee('https://www.youtube.com/watch?v=dQw4w9WgXcQ', false)->assertDontSee('<iframe', false);
    }

    public function test_picture_and_button_blocks_and_hidden_page_title(): void
    {
        $crop = ['name' => 'default', 'x' => 0, 'y' => 0, 'width' => 1200, 'height' => 900];
        $picture = fn (int $id, array $content) => ['medias' => ['picture' => [['id' => $this->media()->id, 'crops' => ['default' => $crop], 'metadatas' => self::META]]]] + $this->block($id, 'picture', $content);
        $page = $this->show([
            $picture(1, ['width' => 'tam', 'title' => ['tr' => 'Görsel üstü']]),
            $picture(2, ['width' => 'kucuk', 'link_url' => ['tr' => 'https://ortak.example.net/']]),
            ['blocks' => ['buttons' => [$this->row(31, 'buttons', ['link_label' => ['tr' => 'Başvur'], 'link_url' => ['tr' => '/basvuru']]), $this->row(32, 'buttons', ['link_label' => ['tr' => 'Adressiz']])]]] + $this->block(3, 'buttons', ['align' => 'orta']),
        ], ['hide_title' => true]);

        $this->get('/deneme')->assertOk()->assertSee('<h1 class="sr-only">Deneme</h1>', false)->assertSeeInOrder(['Görsel üstü', 'href="https://ortak.example.net/"', 'href="/basvuru"', 'Başvur'], false)->assertDontSee('Adressiz');
        app(PageRepository::class)->updateBasic($page->id, ['hide_title' => false]);
        $this->get('/deneme')->assertOk()->assertDontSee('<h1 class="sr-only">', false);
    }

    public function test_a_section_can_belong_to_one_language(): void
    {
        $blocks = [$this->block(1, 'richtext', ['text' => ['tr' => '<p>Ortak</p>', 'en' => '<p>Shared</p>']]), $this->block(2, 'richtext', ['text' => ['tr' => '<p>Yalnız Türkçe</p>', 'en' => '<p>Turkish only</p>'], 'only_locale' => 'tr'])];
        $this->show($blocks, ['title' => ['tr' => 'Deneme', 'en' => 'Trial'], 'slug' => ['tr' => 'deneme', 'en' => 'trial']], ['tr', 'en']);

        $this->get('/deneme')->assertOk()->assertSee('Yalnız Türkçe');
        $this->get('/en/trial')->assertOk()->assertSee('Shared')->assertDontSee('Turkish only');
    }

    public function test_imported_pictures_that_differ_by_language_stay_in_their_own_language(): void
    {
        $picture = fn (int $id) => ['type' => 'picture', 'texts' => [], 'plain' => ['width' => 'tam'], 'rows' => [], 'medias' => ['picture' => [['id' => $id, 'alt' => '', 'caption' => '']]]];
        $text = fn (string $text) => ['type' => 'richtext', 'texts' => ['text' => "<p>$text</p>"], 'plain' => [], 'rows' => [], 'medias' => []];
        $blocks = Translations::merge(['tr' => [$picture(1), $text('Bir'), $picture(3), $text('Yalnız Türkçe')], 'en' => [$picture(2), $text('One'), $picture(3)]]);

        $this->assertSame([['picture', 'tr'], ['picture', 'en'], ['richtext', null], ['picture', null], ['richtext', null]], array_map(fn (array $block) => [$block['type'], $block['plain']['only_locale'] ?? null], $blocks));
        $this->assertSame(['tr' => '<p>Bir</p>', 'en' => '<p>One</p>'], $blocks[2]['texts']['text']);
        $this->assertArrayNotHasKey('locales', $blocks[0]);

        // Türkçede görselli, İngilizcede zeminli ve görselsiz kartlar: biri ötekinin çevirisi sayılmaz.
        $cards = fn (string $title, array $medias, array $plain) => ['type' => 'columns', 'texts' => [], 'plain' => $plain, 'medias' => [], 'rows' => ['columns' => [['texts' => ['title' => $title], 'plain' => [], 'medias' => $medias]]]];
        $blocks = Translations::merge(['tr' => [$cards('Bağ', ['column_image' => [['id' => 5, 'alt' => '', 'caption' => '']]], [])], 'en' => [$cards('Connect', [], ['ground' => 'custom', 'ground_color' => '#550066'])]]);
        $this->assertSame([['tr' => 'Bağ'], ['en' => 'Connect']], array_map(fn (array $block) => $block['rows']['columns'][0]['texts']['title'], $blocks));
    }
}
