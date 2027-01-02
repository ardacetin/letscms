<?php

namespace Tests\Feature;

use A17\Twill\Models\File;
use A17\Twill\Models\Media;
use App\Entries\Types;
use App\Enums\EntryFieldType as Kind;
use App\Models\Entry;
use App\Models\Term;
use App\Models\Type;
use App\Repositories\EntryRepository;
use App\Repositories\TermRepository;
use App\Repositories\TypeRepository;
use App\Support\SiteUrls;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden tanımlanan içerik türleri: alanlar, kayıtlar, kategoriler ve site görünümü. */
class ContentTypesTest extends TestCase
{
    use MakesContent, ManagesSettings;

    /** @param list<array> $fields */
    private function type(string $title, array $fields = [], array $more = []): Type
    {
        $type = app(TypeRepository::class)->create(['title' => $title]);

        return app(TypeRepository::class)->update($type->id, $this->typeForm($title, $fields, $more))->refresh();
    }

    /** Panel formunun gönderdiği alanlar. */
    private function typeForm(string $title, array $fields = [], array $more = []): array
    {
        return $more + [
            'title' => $title, 'published' => true, 'cmsSaveType' => 'update', 'heading' => ['tr' => ''], 'base' => ['tr' => ''], 'singular' => '',
            'archive' => true, 'detail' => true, 'categories' => true, 'builder' => true, 'blocks' => [], 'layout' => 'izgara', 'sort' => 'yeni', 'per_page' => 12,
            'repeaters' => ['fields' => array_map(fn (array $field, int $i) => $field + ['id' => $i + 1], $fields, array_keys($fields))],
        ];
    }

    private function field(Kind $type, string $label, array $more = []): array
    {
        return ['type' => $type->value, 'label' => ['tr' => $label]] + $more;
    }

    private function entry(Type $type, string $title, string $slug, array $fields = [], array $languages = ['tr']): Entry
    {
        return app(EntryRepository::class)->create($this->fields($title, $slug, $fields + ['type_id' => $type->id, 'publish_start_date' => now()->subDay()], $languages))->refresh();
    }

    private function term(Type $type, string $name): Term
    {
        return app(TermRepository::class)->create(['type_id' => $type->id, 'published' => true, 'title' => ['tr' => $name], 'languages' => [['value' => 'tr', 'published' => true]]])->refresh();
    }

    private function photo(string $name, string $alt = ''): array
    {
        $media = Media::query()->create(['uuid' => "deneme/$name.jpg", 'filename' => "$name.jpg", 'width' => 1600, 'height' => 900]);

        return ['id' => $media->id, 'crops' => ['default' => ['name' => 'default', 'x' => 0, 'y' => 0, 'width' => 1600, 'height' => 900]], 'metadatas' => ['default' => [], 'custom' => ['altText' => ['tr' => $alt], 'caption' => null, 'video' => null]]];
    }

    /** Twill, doğrulama hatalarını alan adıyla doğrudan döndürür. */
    private function refused(TestResponse $response, string $field): void
    {
        $response->assertUnprocessable();
        $this->assertArrayHasKey($field, $response->json());
    }

    #[Test]
    public function a_subheading_stays_above_a_gallery(): void
    {
        $type = $this->type('Projeler', [$this->field(Kind::Heading, 'Uygulama'), $this->field(Kind::Gallery, 'Fotoğraflar'), $this->field(Kind::Heading, 'Boş kalan')]);
        $name = collect($type->definition()->fields)->firstWhere('type', Kind::Gallery)->name;
        $entry = $this->entry($type, 'Bahçe', 'bahce', ['medias' => [$name => [$this->photo('bahce', 'Bahçe')]]]);

        $this->get(app(SiteUrls::class)->entry($entry, 'tr'))->assertOk()->assertSee('Uygulama')->assertDontSee('Boş kalan');
    }

    #[Test]
    public function an_admin_defines_a_type_and_an_editor_fills_it(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->get('/admin/types')->assertOk();
        $this->postJson('/admin/types', ['title' => 'Portfolyo', 'starter' => 'portfolyo', 'published' => true])->assertOk();
        $type = Type::query()->sole();
        $this->assertSame('/admin/types/'.$type->id.'/edit', parse_url(route('twill.types.edit', $type->id), PHP_URL_PATH));
        $this->assertSame(['portfolyo', 'Proje', 6], [$type->baseIn('tr'), $type->entryName(), count($type->fields)]);
        $this->get("/admin/types/$type->id/edit")->assertOk()->assertSee('Alan ekle')->assertSee('Tekrarlanan alan grubu');

        $form = $this->typeForm('Portfolyo', [
            $this->field(Kind::Text, 'Müşteri', ['required' => true, 'card' => true]),
            $this->field(Kind::Number, 'Alan', ['unit' => ['tr' => 'm²']]),
            $this->field(Kind::Date, 'Teslim tarihi'),
            $this->field(Kind::Choices, 'Hizmetler', ['choices' => ['tr' => "Tasarım\nYazılım"]]),
            $this->field(Kind::Toggle, 'Ödüllü'),
            $this->field(Kind::Link, 'Web sitesi'),
            $this->field(Kind::RichText, 'Proje hakkında'),
            $this->field(Kind::Group, 'Ekip'),
            $this->field(Kind::Text, 'Kişi', ['child' => true]),
            $this->field(Kind::Email, 'E-posta', ['child' => true]),
            $this->field(Kind::Text, 'İç not', ['hide' => true]),
        ], ['singular' => 'Proje', 'heading' => ['tr' => 'Projelerimiz'], 'base' => ['tr' => 'projeler']]);
        $this->putJson("/admin/types/$type->id", $form)->assertOk();

        $this->actingAs($this->editor(), 'twill_users');
        $this->get('/admin/types')->assertForbidden();
        $this->putJson("/admin/types/$type->id", $form)->assertForbidden();
        $this->get("/admin/entries?tur=$type->id")->assertOk()->assertSee('Portfolyo')->assertSee('Kategoriler')->assertDontSee('Alanlar ve görünüm');
        $this->get('/admin/pages')->assertSee("/admin/entries?tur=$type->id", false);

        $this->postJson("/admin/terms?tur=$type->id", ['title' => ['tr' => 'Kurumsal'], 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]]])->assertOk();
        $term = Term::query()->sole();
        $this->assertSame($type->id, $term->type_id);

        $this->postJson("/admin/entries?tur=$type->id", ['title' => ['tr' => 'Liman projesi'], 'slug' => ['tr' => 'liman-projesi'], 'published' => false, 'languages' => [['value' => 'tr', 'published' => true]]])->assertOk();
        $entry = Entry::query()->sole();
        $this->assertSame($type->id, $entry->type_id);

        $fill = [
            'title' => ['tr' => 'Liman projesi'], 'slug' => ['tr' => 'liman-projesi'], 'published' => true, 'cmsSaveType' => 'update',
            'languages' => [['value' => 'tr', 'published' => true]], 'publish_start_date' => now()->subHour()->format('Y-m-d H:i:s'), 'term_ids' => [$term->id],
            'alan_1' => ['tr' => ''], 'alan_2' => '1250.5', 'alan_3' => '2026-05-14 21:00:00', 'alan_4' => ['Yazılım'], 'alan_5' => true,
            'alan_6' => 'https://www.example.org/liman', 'alan_7' => ['tr' => '<p>Rıhtım <script>x</script>yenilendi.</p>'], 'alan_11' => ['tr' => 'Gizli bütçe'],
            'repeaters' => ['alan_8' => [['id' => 1, 'alan_9' => ['tr' => 'Deniz Su'], 'alan_10' => 'deniz@example.org']]],
        ];
        $this->refused($this->putJson("/admin/entries/$entry->id", $fill), 'alan_1.tr');
        $fill['alan_1'] = ['tr' => 'Mavi <b>Liman</b>'];
        $this->refused($this->putJson("/admin/entries/$entry->id", ['alan_4' => ['Uydurma']] + $fill), 'alan_4.0');
        $this->refused($this->putJson("/admin/entries/$entry->id", ['alan_6' => 'javascript:alert(1)'] + $fill), 'alan_6');
        $this->putJson("/admin/entries/$entry->id", $fill)->assertOk();

        $this->get('/projeler')->assertOk()->assertSee('<h1', false)->assertSee('Projelerimiz')->assertSee('Liman projesi')->assertSee('Mavi &lt;b&gt;Liman', false);
        $this->get('/projeler/liman-projesi')->assertOk()
            ->assertSee('1.250,50 m²')->assertSee('15 Mayıs 2026')->assertSee('Yazılım')->assertSee('Ödüllü')->assertSee('Rıhtım')->assertDontSee('<script>x', false)
            ->assertSee('href="https://www.example.org/liman"', false)->assertSee('example.org/liman')->assertSee('Deniz Su')->assertSee('mailto:deniz@example.org', false)
            ->assertSee('/projeler?kategori=kurumsal', false)->assertDontSee('Gizli bütçe')->assertDontSee('İç not');

        // Form yeniden açıldığında kayıtlı değerler gelir.
        $html = $this->get("/admin/entries/$entry->id/edit")->assertOk()->getContent();

        foreach (['Müşteri', 'Kurumsal', '1250.5', 'Ekip ekle'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }

        $this->assertStringContainsString('deniz@example.org', $html);
    }

    #[Test]
    public function drafts_previews_and_revisions_work_for_entries(): void
    {
        $type = $this->type('Projeler', [$this->field(Kind::Text, 'Müşteri'), $this->field(Kind::Toggle, 'Ödüllü')]);
        $entry = $this->entry($type, 'Köprü', 'kopru', ['alan_1' => ['tr' => 'Eski müşteri'], 'alan_2' => true]);
        $this->get('/projeler/kopru')->assertOk()->assertSee('Eski müşteri')->assertSee('Ödüllü');
        $this->actingAs($this->admin(), 'twill_users');
        $form = ['title' => ['tr' => 'Köprü'], 'slug' => ['tr' => 'kopru'], 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]], 'alan_1' => ['tr' => 'Yeni müşteri']];

        $this->putJson("/admin/entries/preview/$entry->id", $form)->assertOk()->assertSee('Yeni müşteri')->assertDontSee('Ödüllü');
        $this->putJson("/admin/entries/$entry->id", ['cmsSaveType' => 'draft-revision'] + $form)->assertOk();
        $this->get('/projeler/kopru')->assertSee('Eski müşteri')->assertDontSee('Yeni müşteri');

        $old = $entry->revisions()->reorder('id')->first();
        $this->putJson("/admin/entries/$entry->id", ['cmsSaveType' => 'update'] + $form)->assertOk();
        $this->get('/projeler/kopru')->assertSee('Yeni müşteri')->assertDontSee('Ödüllü');

        $this->get("/admin/entries/restoreRevision/$entry->id?revisionId=$old->id")->assertOk()->assertSee('Eski');
        $this->putJson("/admin/entries/$entry->id", ['cmsSaveType' => 'update', 'alan_1' => ['tr' => 'Eski müşteri'], 'alan_2' => true] + $form)->assertOk();
        $this->get('/projeler/kopru')->assertSee('Eski müşteri')->assertSee('Ödüllü');
    }

    #[Test]
    public function type_changes_can_be_drafted_previewed_and_restored(): void
    {
        $type = $this->type('Projeler', [$this->field(Kind::Text, 'Müşteri', ['card' => true])]);
        $this->entry($type, 'Köprü', 'kopru', ['alan_1' => ['tr' => 'Liman AŞ']]);
        $this->actingAs($this->admin(), 'twill_users');
        $form = $this->typeForm('Projeler', [$this->field(Kind::Text, 'İşveren', ['card' => true])], ['heading' => ['tr' => 'Yeni başlık'], 'base' => ['tr' => 'projeler']]);

        $this->putJson("/admin/types/preview/$type->id", $form)->assertOk()->assertSee('Yeni başlık')->assertSee('İşveren')->assertSee('Köprü');
        // Her istek kendi tür listesini okur; testte uygulama ortaktır.
        app(Types::class)->forget();
        $this->putJson("/admin/types/$type->id", ['cmsSaveType' => 'draft-revision'] + $form)->assertOk();
        $this->get('/projeler')->assertSee('Müşteri')->assertDontSee('Yeni başlık');
        $this->putJson("/admin/types/$type->id", $form)->assertOk();
        $this->get('/projeler')->assertSee('İşveren')->assertSee('Yeni başlık')->assertSee('Liman AŞ');

        // Kapatılan seçenek kapalı kalır, alanı silinen değer saklanır.
        $closed = $this->typeForm('Projeler', [], ['heading' => ['tr' => 'Yeni başlık'], 'base' => ['tr' => 'projeler']]);
        unset($closed['archive'], $closed['categories'], $closed['repeaters']);
        $this->putJson("/admin/types/$type->id", $closed)->assertOk();
        $this->assertFalse($type->fresh()->option('archive'));
        $this->assertSame([], $type->fresh()->fields);
        $this->get('/projeler')->assertNotFound();
        $this->get('/projeler/kopru')->assertOk()->assertDontSee('Liman AŞ');
        $this->putJson("/admin/types/$type->id", $form)->assertOk();
        $this->get('/projeler/kopru')->assertSee('Liman AŞ');

        $this->putJson("/admin/types/$type->id", ['published' => false] + $form)->assertOk();
        $this->get('/projeler')->assertNotFound();
        $this->get('/projeler/kopru')->assertNotFound();
    }

    #[Test]
    public function the_type_form_explains_mistakes(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $other = $this->type('Ekip');
        $type = $this->type('Projeler');
        $this->actingAs($this->admin(), 'twill_users');
        $send = fn (array $fields, array $more = []) => $this->putJson("/admin/types/$type->id", $this->typeForm('Projeler', $fields, $more));

        $this->refused($send([$this->field(Kind::Text, '')]), 'repeaters.fields.0.label.tr');
        $this->refused($send([$this->field(Kind::Select, 'Durum')]), 'repeaters.fields.0.choices.tr');
        $this->refused($send([$this->field(Kind::Relation, 'Ekip')]), 'repeaters.fields.0.related');
        $this->refused($send([$this->field(Kind::Group, 'Ekip')]), 'repeaters.fields.0.type');
        $this->refused($send([$this->field(Kind::Text, 'Kişi', ['child' => true])]), 'repeaters.fields.0.child');
        $this->refused($send([['type' => 'php', 'label' => ['tr' => 'x']]]), 'repeaters.fields.0.type');

        foreach (['admin', 'haberler', 'hakkimizda', $other->baseIn('tr')] as $base) {
            $this->refused($send([], ['base' => ['tr' => $base]]), 'title');
        }

        $send([], ['base' => ['tr' => 'hakkimizda'], 'archive' => false])->assertOk();
        $this->refused($this->postJson('/admin/types', ['title' => 'Ekip']), 'title');

        // Sayfa da türün adresini alamaz.
        $send([], ['base' => ['tr' => 'projeler']])->assertOk();
        $this->postJson('/admin/pages', ['title' => ['tr' => 'Projeler'], 'slug' => ['tr' => 'projeler'], 'languages' => [['value' => 'tr', 'published' => true]]])->assertUnprocessable();
    }

    #[Test]
    public function addresses_follow_the_type_and_old_ones_redirect(): void
    {
        $type = $this->type('Projeler', [], ['heading' => ['tr' => 'Projeler', 'en' => 'Projects'], 'base' => ['tr' => 'projeler', 'en' => 'projects']]);
        $team = $this->type('Ekip');
        $this->entry($type, 'Köprü', 'kopru', ['title' => ['tr' => 'Köprü', 'en' => 'Bridge'], 'slug' => ['tr' => 'kopru', 'en' => 'bridge']], ['tr', 'en']);
        // Aynı ad iki ayrı türde aynı adresi kullanabilir.
        $this->assertSame('kopru', $this->entry($team, 'Köprü', 'kopru')->getSlug('tr'));
        $this->get('/ekip/kopru')->assertOk();
        $this->get('/en/projects/bridge')->assertOk()->assertSee('Bridge')->assertSee('hreflang="tr"', false);
        $this->get('/projeler')->assertOk()->assertSee('rel="alternate" hreflang="en"', false);
        $this->get('/en/projects')->assertOk();

        app(TypeRepository::class)->update($type->id, $this->typeForm('Projeler', [], ['heading' => ['tr' => 'İşler', 'en' => 'Projects'], 'base' => ['tr' => 'isler', 'en' => 'projects']]));
        $this->get('/projeler')->assertRedirect('/isler');
        $this->get('/projeler/kopru')->assertRedirect('/isler/kopru');
        $this->get('/isler/kopru')->assertOk();
        $this->get('/isler/yok')->assertNotFound();
        $this->get('/isler?kategori=yok')->assertNotFound();
    }

    #[Test]
    public function archives_filter_sort_and_paginate(): void
    {
        $type = $this->type('Etkinlikler', [$this->field(Kind::Date, 'Başlangıç')], ['sort' => 'tarih', 'per_page' => 2, 'layout' => 'liste']);
        [$a, $b] = [$this->term($type, 'Atölye'), $this->term($type, 'Sergi')];
        $this->entry($type, 'Üçüncü iş', 'uc', ['alan_1' => '2026-09-01', 'term_ids' => [$a->id]]);
        $this->entry($type, 'Birinci iş', 'bir', ['alan_1' => '2026-03-01', 'term_ids' => [$a->id, $b->id]]);
        $this->entry($type, 'İkinci iş', 'iki', ['alan_1' => '2026-06-01', 'term_ids' => [$b->id]]);
        $this->entry($type, 'Taslak iş', 'taslak', ['published' => false]);

        $this->get('/etkinlikler')->assertOk()->assertSeeInOrder(['Birinci iş', 'İkinci iş'])->assertDontSee('Üçüncü iş')->assertDontSee('Taslak iş')->assertSee('page=2', false);
        $this->get('/etkinlikler?page=2')->assertOk()->assertSee('Üçüncü iş');
        $this->get('/etkinlikler?page=3')->assertNotFound();
        $this->get('/etkinlikler?kategori=sergi')->assertOk()->assertSeeInOrder(['Birinci iş', 'İkinci iş'])->assertDontSee('Üçüncü iş')->assertSee('<title>Sergi', false);
        $this->get('/etkinlikler?kategori[]=x')->assertNotFound();
    }

    #[Test]
    public function media_documents_and_relations_appear_on_the_entry(): void
    {
        $team = $this->type('Ekip', [$this->field(Kind::Text, 'Görevi', ['card' => true])], ['detail' => false]);
        $person = $this->entry($team, 'Deniz Su', 'deniz-su', ['alan_1' => ['tr' => 'Mimar']]);
        $type = $this->type('Projeler', [
            $this->field(Kind::Image, 'Plan'), $this->field(Kind::Gallery, 'Fotoğraflar'), $this->field(Kind::Document, 'Broşür'),
            $this->field(Kind::Relation, 'Proje ekibi', ['related' => (string) $team->id]), $this->field(Kind::Video, 'Tanıtım'),
        ]);
        $file = File::query()->create(['uuid' => 'b/brosur.pdf', 'filename' => 'brosur.pdf', 'size' => 1000]);
        $entry = $this->entry($type, 'Köprü', 'kopru', [
            'medias' => ['gorsel_1' => [$this->photo('plan', 'Kat planı')], 'gorsel_2' => [$this->photo('bir', 'Ön cephe'), $this->photo('iki', 'Arka cephe')], 'belge_3[tr]' => [['id' => $file->id]]],
            'alan_4' => [$person->id], 'alan_5' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);

        $html = $this->get('/projeler/kopru')->assertOk()->assertSee('Kat planı')->assertSee('Ön cephe')->assertSee('Arka cephe')->assertSee('brosur.pdf')->assertSee('Deniz Su')->assertSee('Mimar')
            ->assertSee('galeri-penceresi')->assertDontSee('youtube.com/embed', false)->assertDontSee('/ekip/deniz-su')->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->get('/ekip/deniz-su')->assertNotFound();
        $this->get('/ekip')->assertOk()->assertSee('Deniz Su')->assertSee('Mimar');
        // Kapak seçilmeyince listede ilk görsel alanı durur.
        $this->get('/projeler')->assertSee('deneme/plan.jpg', false);

        $this->actingAs($this->admin(), 'twill_users');
        $this->putJson("/admin/entries/duplicate/$entry->id")->assertOk();
        $copy = Entry::query()->latest('id')->first();
        $this->assertSame([$type->id, 'kopru-kopya', false, 3], [$copy->type_id, $copy->getSlug('tr'), (bool) $copy->published, $copy->medias->count()]);
        $this->assertEquals($entry->data, $copy->data);
    }

    #[Test]
    public function blocks_menus_search_and_sitemap_know_the_types(): void
    {
        $type = $this->type('Projeler', [$this->field(Kind::Text, 'Müşteri')]);
        $term = $this->term($type, 'Kamu');
        $this->entry($type, 'Köprü', 'kopru', ['alan_1' => ['tr' => 'Karayolları Zümrüt'], 'term_ids' => [$term->id]]);
        $this->entry($type, 'Tünel', 'tunel');
        $this->page('Örnek', 'ornek', ['blocks' => [$this->block(1, 'entries', ['content_type' => (string) $type->id, 'category' => "$type->id-$term->id", 'title' => ['tr' => 'Son işler'], 'count' => 3, 'all_link' => true])]]);
        $this->get('/ornek')->assertOk()->assertSee('Son işler')->assertSee('/projeler/kopru', false)->assertDontSee('Tünel')->assertSee('href="/projeler"', false);

        $this->publishSettings('menuler', ['header' => [['page' => 't'.$type->id, 'file' => '', 'label' => [], 'url' => '', 'child' => false, 'description' => []]]]);
        $this->get('/ornek')->assertSee('>Projeler</a>', false);

        $this->publishSettings('entegrasyonlar', ['search_own' => true]);
        $this->get('/arama?q=zümrüt')->assertOk()->assertSee('/projeler/kopru', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/projeler</loc>', false)->assertSee('/projeler/kopru</loc>', false);

        app(TypeRepository::class)->update($type->id, $this->typeForm('Projeler', [$this->field(Kind::Text, 'Müşteri')], ['noindex' => true]));
        $this->get('/arama?q=zümrüt')->assertOk()->assertDontSee('/projeler/kopru', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/projeler', false);
        $this->get('/projeler/kopru')->assertOk()->assertSee('noindex', false);
    }

    #[Test]
    public function requests_cannot_move_entries_or_bypass_permissions(): void
    {
        [$a, $b] = [$this->type('Projeler'), $this->type('Ekip')];
        $entry = $this->entry($a, 'Köprü', 'kopru');
        $foreign = $this->term($b, 'Mimar');
        $form = ['title' => ['tr' => 'Köprü'], 'slug' => ['tr' => 'kopru'], 'published' => true, 'cmsSaveType' => 'update', 'languages' => [['value' => 'tr', 'published' => true]]];
        $this->putJson("/admin/entries/$entry->id", $form)->assertUnauthorized();

        $this->actingAs($this->editor(), 'twill_users');
        $this->putJson("/admin/entries/$entry->id", ['type_id' => $b->id] + $form)->assertOk();
        $this->assertSame($a->id, $entry->fresh()->type_id);
        $this->putJson("/admin/entries/$entry->id", ['term_ids' => [$foreign->id]] + $form)->assertUnprocessable();
        $this->getJson("/admin/entries?tur=$b->id")->assertOk()->assertJsonCount(0, 'tableData');
        $this->getJson("/admin/entries?tur=$a->id")->assertOk()->assertJsonCount(1, 'tableData');
        $this->get('/admin/entries?tur=999')->assertNotFound();
        $this->postJson('/admin/types', ['title' => 'Yeni'])->assertForbidden();
        $this->get("/admin/types/$a->id/edit")->assertForbidden();

        $viewer = auth('twill_users')->user();
        DB::table($viewer->getTable())->where('id', $viewer->id)->update(['role' => 'VIEWONLY']);
        $this->actingAs($viewer->fresh(), 'twill_users');
        $this->postJson("/admin/entries?tur=$a->id", $form)->assertForbidden();
        $this->putJson("/admin/entries/$entry->id", $form)->assertForbidden();
    }
}
