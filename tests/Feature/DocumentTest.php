<?php

namespace Tests\Feature;

use A17\Twill\Models\File;
use A17\Twill\Models\User;
use App\Repositories\PageRepository;
use App\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;
use ZipArchive;

class DocumentTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private ?User $editorAccount = null;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('twill_file_library', ['url' => 'http://localhost/storage/uploads']);
    }

    private function upload(string $name, string $content, array $extra = []): TestResponse
    {
        // Sahte yükleme türü adından tahmin eder; içerik denetimi için gerçek dosya gerekir.
        $path = tempnam(sys_get_temp_dir(), 'belge');
        file_put_contents($path, $content);

        try {
            return $this->post('/admin/file-library/files', $extra + [
                'qqfilename' => $name, 'qqfile' => new UploadedFile($path, $name, test: true),
                'qqtotalfilesize' => 1, 'unique_folder_name' => 'klasor-'.md5($name),
            ], ['Accept' => 'application/json']);
        } finally {
            @unlink($path);
        }
    }

    private function pdf(string $text = ''): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n$text\ntrailer<</Root 1 0 R>>\n%%EOF";
    }

    private function document(string $name = 'Yönetmelik 2026.pdf', string $text = ''): File
    {
        $this->actingAs($this->editorAccount ??= $this->editor(), 'twill_users');
        $this->upload($name, $this->pdf($text))->assertOk();

        return File::query()->latest('id')->firstOrFail();
    }

    /** @param list<array{content: array, files: array<string, list<array{id: int}>>}> $rows dosyalar "rol[dil]" adıyla */
    private function documentsBlock(array $rows): array
    {
        return ['blocks' => ['documents' => array_map(fn (array $row, int $index) => [
            'id' => 1_700_000_100_000 + $index, 'type' => 'dynamic-repeater-documents', 'editor_name' => 'default',
            'content' => $row['content'], 'medias' => $row['files'], 'browsers' => [], 'blocks' => [],
        ], $rows, array_keys($rows))]] + $this->block(1, 'documents', ['title' => ['tr' => 'Mevzuat', 'en' => 'Legislation']]);
    }

    public function test_editor_uploads_a_document_with_a_safe_name_and_the_real_size(): void
    {
        $file = $this->document('Çalışma Yönetmeliği #1 (son).pdf');

        $this->assertSame('calisma-yonetmeligi-1-son.pdf', $file->filename);
        $this->assertSame(strlen($this->pdf()), (int) $file->getRawOriginal('size'));
        Storage::disk('twill_file_library')->assertExists($file->uuid);
    }

    public function test_office_documents_are_recognised_by_content(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'odt');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('mimetype', 'application/vnd.oasis.opendocument.text');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
        $zip->addFromString('content.xml', '<x/>');
        $zip->close();

        $this->actingAs($this->editor(), 'twill_users');
        $this->upload('Tutanak.ODT', (string) file_get_contents($path))->assertOk();
        $this->assertDatabaseHas('twill_files', ['filename' => 'tutanak.odt']);
        unlink($path);
    }

    /** @return array<string, array{string, string, array<string, mixed>}> */
    public static function refused(): array
    {
        return [
            'betik' => ['kabuk.php', '<?php echo 1;', []],
            'betik uzantısı' => ['kabuk.php', "%PDF-1.4\n", []],
            'betik içeriği' => ['belge.pdf', '<?php echo 1;', []],
            'web sayfası' => ['belge.pdf', '<!DOCTYPE html><html><script>1</script></html>', []],
            'svg' => ['cizim.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>', []],
            'makrolu belge' => ['belge.docm', "PK\x03\x04", []],
            'türü uymayan' => ['belge.docx', "%PDF-1.4\n", []],
            'dizin dışı' => ['belge.pdf', "%PDF-1.4\n", ['unique_folder_name' => '../../public']],
            'uzantısız' => ['belge', "%PDF-1.4\n", []],
        ];
    }

    #[DataProvider('refused')]
    public function test_other_files_are_refused(string $name, string $content, array $extra): void
    {
        $this->actingAs($this->editor(), 'twill_users');

        $this->upload($name, $content, $extra)->assertUnprocessable();
        $this->assertDatabaseCount('twill_files', 0);
        $this->assertSame([], Storage::disk('twill_file_library')->allFiles());
    }

    public function test_size_limit_applies_on_the_server(): void
    {
        config(['twill.file_library.filesize_limit' => 1]);
        $this->actingAs($this->editor(), 'twill_users');

        $this->upload('buyuk.pdf', $this->pdf(str_repeat('a', 1024 * 1024)))->assertUnprocessable();
    }

    public function test_library_needs_permission(): void
    {
        $file = $this->document();
        $this->app['auth']->guard('twill_users')->logout();
        $this->getJson('/admin/file-library/files')->assertUnauthorized();

        $this->publishSettings('yetkiler', array_map(fn () => [], array_filter(app(Settings::class)->live('yetkiler'), is_array(...))));
        $this->actingAs($this->editorAccount->refresh(), 'twill_users');

        $this->getJson('/admin/file-library/files')->assertForbidden();
        $this->upload('x.pdf', $this->pdf())->assertForbidden();
        $this->deleteJson("/admin/file-library/files/$file->id")->assertForbidden();
        Storage::disk('twill_file_library')->assertExists($file->uuid);
    }

    public function test_block_lists_documents_and_falls_back_to_the_main_language_file(): void
    {
        $turkish = $this->document('Yönetmelik.pdf');
        $english = $this->document('Regulation.pdf', 'English');
        $rows = [
            ['content' => ['title' => ['tr' => 'Yönetmelik', 'en' => 'Regulation'], 'text' => ['tr' => 'Yürürlükteki metin']], 'files' => ['document[tr]' => [['id' => $turkish->id]], 'document[en]' => [['id' => $english->id]]]],
            ['content' => ['title' => ['tr' => 'Tüzük', 'en' => 'Charter']], 'files' => ['document[tr]' => [['id' => $turkish->id]]]],
            ['content' => ['title' => ['tr' => 'Dosyasız']], 'files' => []],
            ['content' => ['title' => ['en' => 'Yalnız İngilizce']], 'files' => ['document[tr]' => [['id' => $turkish->id]]]],
        ];
        $this->page('Belgeler', 'belgeler', ['title' => ['tr' => 'Belgeler', 'en' => 'Documents'], 'slug' => ['tr' => 'belgeler', 'en' => 'documents'], 'blocks' => [$this->documentsBlock($rows)]], ['tr', 'en']);

        $this->get('/belgeler')->assertOk()
            ->assertSee('/storage/uploads/'.$turkish->uuid, false)->assertDontSee($english->uuid)
            ->assertSee('Yürürlükteki metin')->assertSee('PDF, 1 KB')->assertDontSee('Dosyasız')->assertDontSee('Yalnız İngilizce')
            ->assertDontSee('hreflang="tr" >', false);
        $this->get('/en/documents')->assertOk()
            ->assertSee($english->uuid)
            ->assertSee('<span lang="tr">Türkçe</span>', false);
    }

    public function test_buttons_and_menus_link_to_a_document(): void
    {
        $file = $this->document();
        $block = ['medias' => ['link_file[tr]' => [['id' => $file->id]]]] + $this->block(2, 'calltoaction', ['title' => ['tr' => 'Tarife'], 'link_label' => ['tr' => 'Tarifeyi aç'], 'link_url' => 'https://example.org/eski']);
        $this->page('Tarife', 'tarife', ['blocks' => [$block]]);
        $this->get('/tarife')->assertSee('href="/storage/uploads/'.$file->uuid.'"', false)->assertDontSee('example.org/eski');

        $link = fn (string $label) => ['header' => [['id' => 1, 'page' => null, 'file' => (string) $file->id, 'label' => ['tr' => $label], 'url' => null, 'child' => false, 'description' => []]]];
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('menuler', $link(''))->assertUnprocessable();
        $this->save('menuler', $link('Fiyat listesi'))->assertOk();
        $this->get('/tarife')->assertDontSee('Fiyat listesi');
        $this->get('/admin/onizleme/tarife')->assertSee('Fiyat listesi');
        $this->publish('menuler')->assertRedirect();
        $this->get('/tarife')->assertSee('Fiyat listesi');

        // Silinen belgenin bağlantısı menüden düşer.
        $file->delete();
        $this->get('/tarife')->assertOk()->assertDontSee('Fiyat listesi');
    }

    public function test_used_document_cannot_be_deleted_and_deleted_document_leaves_no_file(): void
    {
        $file = $this->document();
        $page = $this->page('Belgeler', 'belgeler', ['blocks' => [$this->documentsBlock([['content' => ['title' => ['tr' => 'A']], 'files' => ['document[tr]' => [['id' => $file->id]]]]])]]);

        $this->deleteJson("/admin/file-library/files/$file->id");
        Storage::disk('twill_file_library')->assertExists($file->uuid);

        app(PageRepository::class)->update($page->id, ['blocks' => []]);
        $this->deleteJson("/admin/file-library/files/$file->id")->assertOk();
        Storage::disk('twill_file_library')->assertMissing($file->uuid);
    }

    public function test_replacing_a_document_keeps_its_links_and_removes_the_old_file(): void
    {
        $file = $this->document();
        $old = $file->uuid;
        $this->page('Belgeler', 'belgeler', ['blocks' => [$this->documentsBlock([['content' => ['title' => ['tr' => 'A']], 'files' => ['document[tr]' => [['id' => $file->id]]]]])]]);

        $this->upload('Yeni.pdf', $this->pdf('yeni'), ['media_to_replace_id' => $file->id])->assertOk();

        Storage::disk('twill_file_library')->assertMissing($old);
        $this->get('/belgeler')->assertSee($file->fresh()->uuid)->assertDontSee($old);
    }
}
