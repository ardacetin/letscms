<?php

namespace Tests\Feature;

use A17\Twill\Models\Block;
use A17\Twill\Models\File;
use A17\Twill\Models\Media;
use App\Models\Article;
use App\Models\Page;
use Illuminate\Support\Facades\DB;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Sayfa ve haber kopyalama. */
class CopyTest extends TestCase
{
    use MakesContent, ManagesSettings;

    public function test_page_copy_is_a_draft_with_its_own_address_and_blocks(): void
    {
        $media = Media::query()->create(['uuid' => 'a/kapak.jpg', 'filename' => 'kapak.jpg', 'width' => 1600, 'height' => 900, 'alt_text' => '', 'caption' => '']);
        $file = File::query()->create(['uuid' => 'b/yonerge.pdf', 'filename' => 'yonerge.pdf', 'size' => 1000]);
        $parent = $this->page('Kurumsal', 'kurumsal');
        $documents = $this->block(2, 'documents', []);
        $documents['blocks'] = ['documents' => [['id' => 1_700_000_000_050, 'type' => 'dynamic-repeater-documents', 'editor_name' => 'default', 'content' => ['title' => ['tr' => 'Yönerge', 'en' => 'Guide']],
            'medias' => ['document[tr]' => [['id' => $file->id]], 'document[en]' => [['id' => $file->id]]], 'browsers' => [], 'blocks' => []]]];
        $page = $this->page('Ekibimiz', 'ekibimiz', [
            'title' => ['tr' => 'Ekibimiz', 'en' => 'Our team'], 'slug' => ['tr' => 'ekibimiz', 'en' => 'team'], 'parent_id' => $parent->id, 'noindex' => true,
            'medias' => ['cover' => [['id' => $media->id, 'crops' => ['default' => ['name' => 'default', 'x' => 0, 'y' => 0, 'width' => 1600, 'height' => 900]], 'metadatas' => ['custom' => ['altText' => 'Ekip', 'caption' => null, 'video' => null]]]]],
            'blocks' => [$this->textBlock(1, 'Özgün metin'), $documents],
        ], ['tr', 'en']);

        // Yayımlama yetkisi olmadan da taslak açılabilir.
        $this->actingAs($this->editor(), 'twill_users');
        $this->assertContains(url("/admin/pages/duplicate/$page->id"), array_column($this->getJson('/admin/pages')->assertOk()->json('tableData'), 'duplicate'));
        $this->putJson("/admin/pages/duplicate/$page->id")->assertOk()->assertJsonStructure(['redirect']);
        $copy = $this->newest(Page::class);

        $this->assertNotSame($page->id, $copy->id);
        $this->assertSame([false, $parent->id, true], [(bool) $copy->published, $copy->parent_id, $copy->noindex]);
        $this->assertEquals(['tr' => 'Ekibimiz (kopya)', 'en' => 'Our team (copy)'], $copy->translations->pluck('title', 'locale')->only(['tr', 'en'])->all());
        $this->assertSame(['ekibimiz-kopya', 'our-team-copy'], [$copy->getSlug('tr'), $copy->getSlug('en')]);
        $this->assertSame('Ekip', $copy->medias->first()->pivot->metadatas ? json_decode($copy->medias->first()->pivot->metadatas)->altText : null);
        $this->get('/kurumsal/ekibimiz-kopya')->assertNotFound();
        $this->get('/kurumsal/ekibimiz')->assertOk()->assertSee('Özgün metin');

        // Aynı belge iki dilde de kopyalanır, bloklar özgün kayıttan ayrıdır.
        $row = Block::query()->where('blockable_id', $copy->id)->where('blockable_type', $copy->getMorphClass())->whereNotNull('parent_id')->sole();
        $this->assertEqualsCanonicalizing(['tr', 'en'], $row->files->pluck('pivot.locale')->all());
        $text = $copy->blocks->firstWhere('type', 'app-richtext');
        $text->update(['content' => ['text' => ['tr' => '<p>Değişen metin</p>']]]);
        $this->actingAs($this->admin(), 'twill_users');
        $this->putJson('/admin/pages/publish', ['id' => $copy->id, 'active' => false])->assertOk();
        $this->get('/kurumsal/ekibimiz-kopya')->assertOk()->assertSee('Değişen metin')->assertSee('yonerge.pdf');
        $this->get('/kurumsal/ekibimiz')->assertOk()->assertSee('Özgün metin')->assertDontSee('Değişen metin');

        $this->putJson("/admin/pages/duplicate/$page->id")->assertOk();
        $this->assertSame('ekibimiz-kopya-2', $this->newest(Page::class)->getSlug('tr'));
    }

    public function test_unique_layouts_become_standard_and_article_gets_a_new_date(): void
    {
        $home = $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home', 'blocks' => [$this->textBlock(1, 'Karşılama')]]);
        $article = $this->article('Eski haber', 'eski-haber', ['publish_start_date' => now()->subYear(), 'summary' => ['tr' => 'Özet']]);
        $this->actingAs($this->editor(), 'twill_users');

        $this->putJson("/admin/pages/duplicate/$home->id")->assertOk();
        $this->assertSame(['standard', false], [($copy = $this->newest(Page::class))->template, (bool) $copy->published]);
        $this->assertSame(1, Page::query()->where('template', 'home')->count());
        $this->get('/')->assertOk()->assertSee('Karşılama');

        $this->putJson("/admin/articles/duplicate/$article->id")->assertOk();
        $copy = $this->newest(Article::class);
        $this->assertSame(['Eski haber (kopya)', 'Özet', false], [$copy->title, $copy->summary, (bool) $copy->published]);
        $this->assertTrue($copy->publish_start_date->isToday());
        $this->assertTrue($article->fresh()->publish_start_date->isLastYear());

        // Kopya, panelde olağan biçimde açılıp kaydedilir.
        $this->get("/admin/articles/$copy->id/edit")->assertOk();
    }

    public function test_copying_needs_permission(): void
    {
        $page = $this->page('Sayfa', 'sayfa');
        $this->putJson("/admin/pages/duplicate/$page->id")->assertUnauthorized();
        $viewer = $this->editor();
        DB::table($viewer->getTable())->where('id', $viewer->id)->update(['role' => 'VIEWONLY']);
        $this->actingAs($viewer->fresh(), 'twill_users');
        $this->putJson("/admin/pages/duplicate/$page->id")->assertForbidden();
        $this->assertSame(1, Page::query()->count());
    }

    /** @param class-string<Page|Article> $model */
    private function newest(string $model): Page|Article
    {
        return $model::query()->latest('id')->first();
    }
}
