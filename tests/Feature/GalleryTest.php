<?php

namespace Tests\Feature;

use A17\Twill\Models\Media;
use App\Models\Page;
use App\Repositories\PageRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use MakesContent, ManagesSettings;

    /** @param list<array{string, string}> $photos alternatif metin ve açıklama */
    private function gallery(array $photos, array $content = []): array
    {
        return array_replace($this->block(1, 'gallery', $content + ['title' => ['tr' => 'Açılış günü']]), [
            'medias' => ['gallery' => array_map(function (array $photo, int $i) {
                $media = Media::query()->create(['uuid' => "deneme/foto-$i.jpg", 'filename' => "foto-$i.jpg", 'width' => 1600, 'height' => $i % 2 ? 2000 : 900]);

                return ['id' => $media->id, 'crops' => ['default' => ['name' => 'default', 'x' => 0, 'y' => 0, 'width' => 1600, 'height' => $i % 2 ? 2000 : 900]], 'metadatas' => ['default' => [], 'custom' => ['altText' => ['tr' => $photo[0]], 'caption' => ['tr' => $photo[1]], 'video' => null]]];
            }, $photos, array_keys($photos))],
        ]);
    }

    private function show(array $photos, array $content = []): Page
    {
        return $this->page('Galeri', 'galeri', ['blocks' => [$this->gallery($photos, $content)]]);
    }

    #[Test]
    public function photos_open_enlarged_and_are_named(): void
    {
        $this->show([['Kurdele kesimi', 'Fotoğraf: Ayşe'], ['', '']]);

        $html = $this->get('/galeri')->assertOk()
            ->assertSee('Açılış günü')
            ->assertSee('alt="Kurdele kesimi"', false)
            ->assertSee('data-caption="Fotoğraf: Ayşe"', false)
            ->assertDontSee('<figcaption class="mt-2', false)
            // Alternatif metni yazılmamış fotoğrafın bağlantısı da adsız kalmaz.
            ->assertSee('aria-label="2. fotoğrafı büyüt"', false)
            ->assertSee('id="galeri-penceresi"', false)
            ->getContent();

        $this->assertStringContainsString('gallery-rows', $html);
        $this->assertSame(2, preg_match_all('~<a href="[^"]*/img/deneme/foto-\d\.jpg[^"]*"[^>]*data-photo~', $html));
    }

    #[Test]
    public function pages_without_a_gallery_load_nothing(): void
    {
        $this->page('Düz', 'duz', ['blocks' => [$this->textBlock(1, 'Metin')]]);
        $this->page('Boş galeri', 'bos', ['blocks' => [$this->gallery([])]]);

        foreach (['/duz', '/bos'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('galeri-penceresi')->assertDontSee('Açılış günü');
        }
    }

    #[Test]
    public function layout_and_captions_are_chosen_in_the_panel(): void
    {
        $this->show([['Bir', 'Alt yazı']], ['layout' => 'esit', 'captions' => true]);
        $this->get('/galeri')->assertSee('aspect-square')->assertDontSee('gallery-rows')->assertSee('>Alt yazı</figcaption>', false);

        Page::query()->forceDelete();
        $this->show([['Bir', '']], ['layout' => 'serit']);
        $this->get('/galeri')->assertSee('shelf')->assertSee('shelf flex', false);
    }

    #[Test]
    public function the_gallery_follows_the_page_and_the_panel_rules(): void
    {
        $page = $this->page('Galeri', 'galeri', ['published' => false, 'blocks' => [$this->gallery([['Kurdele kesimi', '']])]]);
        $this->get('/galeri')->assertNotFound();

        app(PageRepository::class)->updateBasic($page->id, ['published' => true]);
        $this->get('/galeri')->assertOk()->assertSee('Kurdele kesimi');

        // Yönetici bloğu kapatınca editör ekleyemez, elle gönderse de reddedilir; önceden eklenen yerinde kalır.
        $this->publishSettings('icerik', ['editor_blocks' => ['app-richtext']]);
        $other = $this->page('Sayfa', 'sayfa');
        $send = fn (array $content) => $this->putJson("/admin/pages/$other->id", [
            'title' => ['tr' => 'Sayfa'], 'slug' => ['tr' => 'sayfa'], 'template' => 'standard', 'published' => true,
            'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => [$this->block(9, 'gallery', $content)],
        ]);

        $this->actingAs($this->editor(), 'twill_users');
        $send(['layout' => 'esit'])->assertUnprocessable();
        $this->get('/galeri')->assertSee('Kurdele kesimi');

        $this->actingAs($this->admin(), 'twill_users');
        $send(['layout' => 'bilinmeyen'])->assertUnprocessable();
        $send(['layout' => 'esit'])->assertOk();
    }
}
