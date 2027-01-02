<?php

namespace Tests\Feature;

use App\Forms\Entries;
use App\Models\Form;
use App\Models\FormEntry;
use App\Models\SettingLog;
use App\Repositories\FormRepository;
use App\Settings\Package;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Form yanıtlarının panelde şifreli saklanması, okunması, indirilmesi ve silinmesi. E-postalar sahtedir. */
class FormEntriesTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const SCREEN = '/admin/form-yanitlari';

    private const SECRET = 'Yalnızca kurumun okuyacağı bir mesaj.';

    private string $directory;

    private Form $form;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['site.contact.rate_limit' => 100]);
        $this->directory = sys_get_temp_dir().'/yanit-test-'.getmypid().'-'.uniqid();
        $this->app->when(Entries::class)->needs('$directory')->give($this->directory);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->directory));
        $this->form = app(FormRepository::class)->create(['title' => 'Başvuru', 'published' => true, 'recipients' => 'alici@example.test', 'repeaters' => ['fields' => [
            ['id' => 1, 'type' => 'ad', 'label' => ['tr' => 'Ad soyad']],
            ['id' => 2, 'type' => 'eposta', 'label' => ['tr' => 'E-posta']],
            ['id' => 3, 'type' => 'uzun-metin', 'label' => ['tr' => 'Not']],
            ['id' => 4, 'type' => 'dosya', 'label' => ['tr' => 'Özgeçmiş'], 'file_count' => 2],
            ['id' => 5, 'type' => 'metin', 'label' => ['tr' => 'Not']],
        ]]]);
    }

    private function submit(array $answers = []): TestResponse
    {
        return $this->post("/form/{$this->form->id}", $answers + ['alan_1' => 'Deniz Örnek', 'alan_2' => 'deniz@example.test', 'alan_3' => self::SECRET, 'locale' => 'tr']);
    }

    private function pdf(string $name): UploadedFile
    {
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'form'), "%PDF-1.4\nGİZLİ BELGE\n%%EOF");

        return new UploadedFile($path, $name, test: true);
    }

    private function files(): int
    {
        return is_dir($this->directory) ? count(File::files($this->directory)) : 0;
    }

    public function test_an_answer_is_stored_encrypted_and_read_in_the_panel(): void
    {
        $this->submit(['alan_4' => [$this->pdf('Öz geçmiş.pdf')]])->assertSessionHas('form_status', [$this->form->id => 'sent']);
        Mail::assertSentCount(1);

        $row = json_encode(DB::table('form_entries')->sole(), JSON_UNESCAPED_UNICODE);
        $file = File::get(File::files($this->directory)[0]->getPathname());

        foreach ([self::SECRET, 'Deniz', 'deniz@', 'geçmiş', 'GİZLİ BELGE', '127.0.0.1'] as $private) {
            $this->assertStringNotContainsString($private, $row.$file);
        }

        $entry = FormEntry::query()->sole();
        $this->assertTrue($entry->mailed);
        $this->actingAs($this->admin(), 'twill_users');
        $this->get('/admin')->assertOk()->assertSee('1 yeni')->assertDontSee('bildirim e-postası gönderilemedi');
        $this->get(self::SCREEN)->assertOk()->assertSee('Deniz Örnek')->assertSee('Yeni, 1 dosya')->assertSee('Başvuru');
        $this->get(self::SCREEN."/$entry->id")->assertOk()->assertSee(self::SECRET)->assertSee('mailto:deniz%40example.test', false)->assertSee('Öz geçmiş.pdf');
        $this->assertNotNull($entry->fresh()->read_at);
        $this->get(self::SCREEN.'?yeni=1')->assertOk()->assertSee('Bu seçime uyan yanıt yok.');

        $download = $this->get(self::SCREEN."/$entry->id/dosya/0")->assertOk()->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('GİZLİ BELGE', $download->getContent());
        $this->assertStringStartsWith('attachment;', $download->headers->get('Content-Disposition'));
        $this->get(self::SCREEN."/$entry->id/dosya/1")->assertNotFound();
    }

    public function test_settings_decide_what_is_kept(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('form-yanitlari', ['files' => false])->assertOk();
        $this->submit(['alan_4' => [$this->pdf('a.pdf')]]);
        $this->assertSame(1, $this->files(), 'Taslak siteyi değiştirmez.');

        $this->publish('form-yanitlari')->assertRedirect();
        $this->submit(['alan_4' => [$this->pdf('b.pdf')]]);
        $this->assertSame(1, $this->files());
        $this->get(self::SCREEN.'/'.FormEntry::query()->max('id'))->assertOk()->assertSee('b.pdf')->assertSee('Panelde saklanmadı');

        $this->publishSettings('form-yanitlari', ['store' => false]);
        $this->submit()->assertSessionHas('form_status', [$this->form->id => 'sent']);
        $this->assertSame(2, FormEntry::query()->count());

        $this->post('/admin/ayarlar/form-yanitlari/surum/1')->assertRedirect();
        $this->publish('form-yanitlari');
        $this->form->update(['options' => ['no_store' => true]]);
        $this->submit();
        $this->assertSame(2, FormEntry::query()->count(), 'Form kendini dışarıda bırakabilir.');
        $this->form->update(['options' => []]);
        $this->submit();
        $this->assertSame(3, FormEntry::query()->count());
        Mail::assertSentCount(5);
    }

    public function test_an_undelivered_email_does_not_lose_the_answer(): void
    {
        Mail::shouldReceive('purge', 'extend');
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP: '.self::SECRET));
        Log::spy();

        $this->submit()->assertSessionHas('form_status', [$this->form->id => 'sent']);
        $this->assertFalse(FormEntry::query()->sole()->mailed);
        Log::shouldHaveReceived('error')->withArgs(fn (string $text, array $context) => ! str_contains($text.json_encode($context, JSON_UNESCAPED_UNICODE), self::SECRET));

        $this->actingAs($this->admin(), 'twill_users');
        $this->get('/admin')->assertSee('1 form yanıtının bildirim e-postası gönderilemedi');
        $this->get(self::SCREEN.'/'.FormEntry::query()->value('id'))->assertSee('Bu yanıtın bildirim e-postası gönderilemedi.');
        $this->get('/admin')->assertDontSee('bildirim e-postası gönderilemedi');
    }

    public function test_a_storage_problem_does_not_stop_the_email(): void
    {
        File::put($this->directory, 'dizin yerine dosya');
        Log::spy();

        $this->submit(['alan_4' => [$this->pdf('a.pdf')]])->assertSessionHas('form_status', [$this->form->id => 'sent']);
        Mail::assertSentCount(1);
        $this->assertSame(0, FormEntry::query()->count());
        Log::shouldHaveReceived('error')->once();
        File::delete($this->directory);
    }

    public function test_expired_answers_and_their_files_are_deleted(): void
    {
        $this->submit(['alan_4' => [$this->pdf('eski.pdf')]]);
        $this->travel(100)->days();
        $this->submit();
        $this->travel(81)->days();
        // Zamanı gelince siteye gelen herhangi bir istek siler.
        $this->get('/');
        $this->assertSame(1, FormEntry::query()->count());
        $this->assertSame(0, $this->files());

        $this->actingAs($this->admin(), 'twill_users');
        // Geri alınamayan silme tek düğmeyle yayımlanmaz; yönetici önce uyarıyı görür.
        $this->save('form-yanitlari', ['days' => 30], type: 'yayinla')->assertOk()->assertJsonPath('redirect', url('/admin/ayarlar/form-yanitlari/yayin'));
        $this->get('/admin/ayarlar/form-yanitlari/yayin')->assertOk()->assertSee('1 yanıt kalıcı olarak silinir');
        $this->assertSame(1, FormEntry::query()->count());
        $this->publish('form-yanitlari');
        $this->assertSame(0, FormEntry::query()->count());
        $this->assertFalse(Cache::has('yanit-siradaki-silme'));
        $this->save('form-yanitlari', ['days' => 0])->assertUnprocessable();
    }

    public function test_answers_can_be_kept_without_a_time_limit(): void
    {
        $this->submit();
        $this->actingAs($this->admin(), 'twill_users');
        $this->save('form-yanitlari', ['forever' => true], type: 'yayinla')->assertOk()->assertJsonMissingPath('redirect');
        $this->travel(4000)->days();
        $this->submit();
        $this->get('/');
        $this->assertSame(2, FormEntry::query()->count());
        $this->get('/admin/form-yanitlari')->assertOk()->assertSee('Yanıtlar siz silene kadar saklanıyor.');
        // Süre yeniden seçilirken silinecekler önce söylenir.
        $this->save('form-yanitlari', ['forever' => false, 'days' => 30], type: 'yayinla')->assertJsonPath('redirect', url('/admin/ayarlar/form-yanitlari/yayin'));
        $this->assertSame(2, FormEntry::query()->count());
    }

    public function test_csv_keeps_every_answer_and_cannot_carry_a_formula(): void
    {
        $this->submit(['alan_1' => '=HYPERLINK("https://example.test")', 'alan_3' => "iki\nsatırlı; metin", 'alan_5' => '+90 555 000 00 00']);
        $this->submit(['alan_5' => '-2+3']);
        $other = Form::query()->whereKeyNot($this->form->id)->first();
        $this->post("/form/$other->id", ['alan_1' => 'Başka Kişi', 'alan_2' => 'baska@example.test', 'alan_3' => 'Başka formun mesajı.', 'locale' => 'tr']);

        $this->actingAs($this->admin(), 'twill_users');
        $file = fopen('php://memory', 'w+');
        fwrite($file, substr($this->get(self::SCREEN.'/csv?form='.$this->form->id)->assertOk()->streamedContent(), 3));
        rewind($file);
        $rows = [];

        while ($row = fgetcsv($file, separator: ';', escape: '')) {
            $rows[] = $row;
        }

        $this->assertCount(3, $rows);
        $this->assertSame(['Tarih', 'Form', 'Dil', 'Ad soyad', 'E-posta', 'Not', 'Özgeçmiş', 'Not'], $rows[0]);
        $this->assertSame("'=HYPERLINK(\"https://example.test\")", $rows[1][3]);
        $this->assertSame("iki\nsatırlı; metin", $rows[1][5]);
        $this->assertSame(['+90 555 000 00 00', "'-2+3"], [$rows[1][7], $rows[2][7]]);
        $this->assertStringContainsString('Başka Kişi', $this->get(self::SCREEN.'/csv')->streamedContent());
        $this->assertStringNotContainsString('Deniz', json_encode(SettingLog::query()->get(), JSON_UNESCAPED_UNICODE));
    }

    public function test_answers_are_deleted_only_when_confirmed(): void
    {
        $this->submit(['alan_4' => [$this->pdf('a.pdf')]]);
        $this->submit();
        $this->submit();
        $other = Form::query()->whereKeyNot($this->form->id)->first();
        $this->post("/form/$other->id", ['alan_1' => 'Başka Kişi', 'alan_2' => 'baska@example.test', 'alan_3' => 'Başka formun mesajı.', 'locale' => 'tr']);
        $first = FormEntry::query()->min('id');

        $this->actingAs($this->admin(), 'twill_users');
        $this->delete(self::SCREEN, ['yanit' => [$first]])->assertSessionHasErrors('onay');
        $this->delete(self::SCREEN, ['onay' => 1])->assertSessionHasErrors('yanit');
        $this->delete(self::SCREEN, ['onay' => 1, 'hepsi' => 0])->assertSessionHasErrors('yanit');
        $this->assertSame(4, FormEntry::query()->count());

        $this->delete(self::SCREEN, ['onay' => 1, 'yanit' => [$first]])->assertRedirect(self::SCREEN);
        $this->assertSame([3, 0], [FormEntry::query()->count(), $this->files()]);
        // Liste açıkken gelen yanıtı kimse görmedi; silinmez.
        $seen = FormEntry::query()->where('form_id', $this->form->id)->max('id');
        $this->get(self::SCREEN.'?form='.$this->form->id)->assertSee('name="son" value="'.$seen.'"', false);
        $this->submit();
        $unseen = FormEntry::query()->max('id');
        $this->delete(self::SCREEN.'?form='.$this->form->id, ['onay' => 1, 'hepsi' => 1])->assertSessionHasErrors('son');
        $this->delete(self::SCREEN.'?form='.$this->form->id, ['onay' => 1, 'hepsi' => 1, 'son' => $seen])->assertRedirect(self::SCREEN.'?form='.$this->form->id);
        $this->assertSame([$unseen], FormEntry::query()->where('form_id', $this->form->id)->pluck('id')->all());
        $this->assertSame(1, FormEntry::query()->where('form_id', $other->id)->count());
        $this->assertSame(2, SettingLog::query()->where('action', 'yanit-sil')->count());
    }

    public function test_only_people_with_the_answers_permission_get_in(): void
    {
        $this->submit(['alan_4' => [$this->pdf('a.pdf')]]);
        $id = FormEntry::query()->value('id');
        $urls = [self::SCREEN, self::SCREEN."/$id", self::SCREEN."/$id/dosya/0", self::SCREEN.'/csv', '/admin/ayarlar/form-yanitlari'];
        $this->get(self::SCREEN)->assertRedirect();

        // Formları düzenleyebilmek, yazılanları okumaya yetmez.
        $this->publishSettings('yetkiler', ['publisher_formlar' => ['gor', 'duzenle', 'yayimla', 'geri-al']]);
        $editor = $this->editor();
        $this->actingAs($editor, 'twill_users');
        array_map(fn (string $url) => $this->get($url)->assertForbidden(), $urls);
        $this->delete(self::SCREEN, ['onay' => 1, 'yanit' => [$id]])->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Form yanıtları');

        $this->publishSettings('yetkiler', ['publisher_yanitlar' => ['gor']]);
        array_map(fn (string $url) => $this->get($url)->assertOk(), $urls);
        $this->get(self::SCREEN)->assertDontSee('Yanıtları sil');
        $this->delete(self::SCREEN, ['onay' => 1, 'yanit' => [$id]])->assertForbidden();
        $this->assertSame(1, FormEntry::query()->count());
    }

    public function test_answers_stay_out_of_the_settings_package_and_survive_a_changed_key(): void
    {
        $this->submit();
        $this->assertStringNotContainsString('Deniz', json_encode(app(Package::class)->export(), JSON_UNESCAPED_UNICODE));

        DB::table('form_entries')->update(['payload' => 'çözülemeyen']);
        $this->actingAs($this->admin(), 'twill_users');
        $this->get(self::SCREEN)->assertOk()->assertSee('Açılamıyor');
        $this->get(self::SCREEN.'/'.FormEntry::query()->value('id'))->assertOk()->assertSee('APP_PREVIOUS_KEYS');
        $this->get(self::SCREEN.'/csv')->assertOk()->streamedContent();
    }
}
