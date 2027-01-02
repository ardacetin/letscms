<?php

namespace Tests\Feature;

use App\Enums\FormFieldType;
use App\Forms\Templates;
use App\Mail\FormMessage;
use App\Mail\FormReply;
use App\Models\Form;
use App\Newsletter\Newsletter;
use App\Repositories\FormRepository;
use App\Settings\Secrets;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden kurulan formların soru türleri, koşulları, adımları ve gönderim sonrası. E-postalar sahtedir. */
class FormBuilderTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        config(['site.contact.rate_limit' => 100]);
    }

    /** @param list<array<string, mixed>> $questions sırayla alan_1, alan_2… */
    private function form(array $questions, array $more = []): Form
    {
        $fields = array_map(fn (array $question, int $index) => ['id' => $index + 1] + $question + ['label' => ['tr' => 'Soru '.($index + 1)]], $questions, array_keys($questions));
        $form = app(FormRepository::class)->create($more + ['title' => 'Deneme formu', 'published' => true, 'recipients' => 'alici@example.test', 'repeaters' => ['fields' => $fields]]);
        $this->page('Form sayfası', 'form-sayfasi', ['form_id' => $form->id]);

        return $form->refresh();
    }

    private function submit(Form $form, array $answers): TestResponse
    {
        return $this->from('/form-sayfasi')->post("/form/$form->id", $answers + ['locale' => 'tr']);
    }

    private function mailed(): string
    {
        return Mail::sent(FormMessage::class)->last()->render();
    }

    public static function answers(): array
    {
        return [
            'tek seçim' => [['type' => 'secim', 'choices' => ['tr' => "Bir\nİki"]], 'İki', 'Üç', 'İki'],
            'çoklu seçim' => [['type' => 'coklu', 'choices' => ['tr' => "Bir\nİki\nÜç"]], ['Bir', 'Üç'], ['Bir', 'Dört'], 'Bir, Üç'],
            'posta adresi' => [['type' => 'adres'], "Örnek Sokak 1\nAnkara", str_repeat('a', 501), 'Örnek Sokak 1'],
            'web adresi' => [['type' => 'web'], 'example.test/sayfa', 'javascript:alert(1)', 'https://example.test/sayfa'],
            'sayı' => [['type' => 'sayi', 'low' => 1, 'high' => 5], '3', '6', '3'],
            'ileri tarih' => [['type' => 'tarih', 'dates' => 'gelecek'], '2099-03-05', '2001-01-01', '5 Mart 2099'],
            'geçmiş tarih' => [['type' => 'tarih', 'dates' => 'gecmis'], '2001-01-02', '2099-01-01', '2 Ocak 2001'],
            'saat' => [['type' => 'saat'], '14:30', '25:00', '14:30'],
            'yıldız' => [['type' => 'puan'], '4', '6', '4 / 5'],
            'ölçek' => [['type' => 'olcek', 'low' => 0, 'high' => 10], '0', '11', '0 (0–10)'],
        ];
    }

    #[DataProvider('answers')]
    public function test_each_question_type_checks_and_reports_its_answer(array $question, mixed $right, mixed $wrong, string $mailed): void
    {
        $form = $this->form([$question + ['required' => true]]);

        foreach ([$wrong, null, ['dizi' => ['iç' => 'içe']]] as $answer) {
            $this->submit($form, ['alan_1' => $answer])->assertRedirect("/form-sayfasi#form-$form->id");
            $this->get('/form-sayfasi')->assertOk()->assertSee('aria-invalid="true"', false);
        }

        Mail::assertNothingSent();
        $this->submit($form, ['alan_1' => $right])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertStringContainsString($mailed, $this->mailed());
        $this->get('/form-sayfasi')->assertOk()->assertSee('data-row="alan_1"', false);
    }

    public function test_conditional_questions_and_steps_follow_the_answers(): void
    {
        $form = $this->form([
            ['type' => 'secim', 'choices' => ['tr' => "Evet\nHayır"], 'required' => true],
            ['type' => 'metin', 'required' => true, 'when_field' => '1', 'when_rule' => 'esit', 'when_value' => 'Evet'],
            ['type' => 'metin', 'required' => true, 'when_field' => '2', 'when_rule' => 'dolu'],
            ['type' => 'sayfa', 'when_field' => '1', 'when_rule' => 'degil', 'when_value' => 'Evet'],
            ['type' => 'metin', 'required' => true],
        ]);

        $this->get('/form-sayfasi')->assertSee('data-row="alan_4"', false)->assertSee(e('{"field":"alan_1","rule":"esit","values":["Evet"]}'), false);

        // "Evet": ikinci soru zorunlu, ikinci adım kapalı.
        $this->submit($form, ['alan_1' => 'Evet'])->assertSessionHasErrors(['alan_2'], errorBag: "form-$form->id")->assertSessionDoesntHaveErrors(['alan_3', 'alan_5'], errorBag: "form-$form->id");
        $this->submit($form, ['alan_1' => 'Evet', 'alan_2' => 'dolu', 'alan_3' => 'zincir', 'alan_5' => 'KAPALI ADIM'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertStringNotContainsString('KAPALI ADIM', $this->mailed());

        // "Hayır": gizli sorunun gönderilen yanıtı yok sayılır, ona bağlı soru da kapanır.
        $this->submit($form, ['alan_1' => 'Hayır', 'alan_2' => 'GİZLİ YANIT', 'alan_5' => 'adım'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertStringNotContainsString('GİZLİ YANIT', $this->mailed());
        $this->assertStringNotContainsString('Soru 3', $this->mailed());
        $this->submit($form, ['alan_1' => 'Hayır'])->assertSessionHasErrors(['alan_5'], errorBag: "form-$form->id");
    }

    public function test_conditions_and_answers_work_across_languages(): void
    {
        $form = $this->form([
            ['type' => 'secim', 'label' => ['tr' => 'Katılım', 'en' => 'Attendance'], 'choices' => ['tr' => "Yerinde\nÇevrim içi", 'en' => "In person\nOnline"], 'required' => true],
            ['type' => 'metin', 'label' => ['tr' => 'Şehir', 'en' => 'City'], 'required' => true, 'when_field' => '1', 'when_value' => 'Yerinde'],
            ['type' => 'tarih', 'label' => ['tr' => 'Gün', 'en' => 'Day']],
        ]);

        $this->submit($form, ['locale' => 'en', 'alan_1' => 'In person'])->assertSessionHasErrors(['alan_2'], errorBag: "form-$form->id");
        $this->submit($form, ['locale' => 'en', 'alan_1' => 'In person', 'alan_2' => 'Izmir', 'alan_3' => '2030-05-04'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $mail = $this->mailed();

        foreach (['Katılım: Yerinde', 'Şehir: Izmir', 'Gün: 4 Mayıs 2030'] as $line) {
            $this->assertStringContainsString($line, $mail);
        }
    }

    public function test_files_travel_with_the_email_and_are_not_kept_when_the_form_opts_out(): void
    {
        $form = $this->form([['type' => 'dosya', 'file_kind' => 'belge', 'file_size' => 1, 'file_count' => 2, 'required' => true]], ['no_store' => true]);
        // Laravel'in sahte dosyası türü adından söyler; gerçek dosyada içerik okunur.
        $file = function (string $name, string $content): UploadedFile {
            file_put_contents($path = tempnam(sys_get_temp_dir(), 'form'), $content);

            return new UploadedFile($path, $name, test: true);
        };
        $pdf = fn (string $name, int $kilobytes = 1) => $file($name, "%PDF-1.4\n".str_repeat('x', $kilobytes * 1024)."\n%%EOF");
        $stored = fn () => collect([storage_path('app'), public_path('uploads')])->filter(fn (string $path) => is_dir($path))->sum(fn (string $path) => iterator_count(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS))));
        $before = $stored();

        $this->get('/form-sayfasi')->assertSee('enctype="multipart/form-data"', false)->assertSee('name="alan_1[]"', false);

        foreach ([
            'uzantı' => [UploadedFile::fake()->image('resim.png')],
            'betik' => [$file('belge.pdf', '<?php echo 1;')],
            'program' => [$file('belge.php', '%PDF-1.4')],
            'boyut' => [$pdf('buyuk.pdf', 1100)],
            'sayı' => [$pdf('a.pdf'), $pdf('b.pdf'), $pdf('c.pdf')],
            'metin' => ['dosya değil'],
        ] as $case => $files) {
            $this->submit($form, ['alan_1' => $files]);
            $this->assertStringContainsString('aria-invalid="true"', $this->get('/form-sayfasi')->assertOk()->getContent(), $case);
        }

        Mail::assertNothingSent();
        $this->submit($form, ['alan_1' => [$pdf("Öz\"geçmiş\r\n.pdf"), $pdf('ek.PDF')]])->assertSessionHas('form_status', [$form->id => 'sent']);
        $mail = Mail::sent(FormMessage::class)->sole();
        $this->assertStringContainsString('Öz-geçmiş.pdf, ek.pdf', $mail->render());
        $this->assertSame(['Öz-geçmiş.pdf', 'ek.pdf'], array_column($mail->attachments(), 'as'));
        $this->assertSame($before, $stored());
    }

    public function test_security_question_hidden_field_and_traps(): void
    {
        $form = $this->form([
            ['type' => 'guvenlik', 'label' => ['tr' => 'Türkiye’nin başkenti?'], 'choices' => ['tr' => 'Ankara']],
            ['type' => 'gizli', 'label' => ['tr' => 'Kampanya'], 'param' => 'kampanya', 'required' => true],
        ]);

        $page = $this->get('/form-sayfasi?kampanya='.urlencode('"><script>x</script>'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>x', $page);
        $this->assertStringNotContainsString('Ankara', $page);
        $this->get('/form-sayfasi?kampanya[]=dizi')->assertOk();

        $this->submit($form, ['alan_1' => 'İzmir'])->assertSessionHasErrors(['alan_1' => __('site.form.quiz')], errorBag: "form-$form->id");
        $this->submit($form, ['alan_1' => ' ANKARA ', 'web_sitesi' => 'https://spam.example'])->assertSessionHas('form_status', [$form->id => 'failed']);
        $this->submit($form, ['alan_1' => 'ankara', 'form_sure' => '0'])->assertSessionHas('form_status', [$form->id => 'failed']);
        Mail::assertNothingSent();

        $this->submit($form, ['alan_1' => ' ANKARA ', 'alan_2' => 'bahar', 'form_sure' => '12'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertStringContainsString('Kampanya: bahar', $this->mailed());
        $this->assertStringNotContainsString('başkenti', $this->mailed());
    }

    public function test_form_opens_closes_and_stops_at_its_limit(): void
    {
        $form = $this->form([['type' => 'metin']], ['max_submissions' => 1, 'closed' => ['tr' => 'Kayıtlar doldu.'], 'opens_at' => now()->subDay()->toDateTimeString(), 'closes_at' => now()->addDay()->toDateTimeString()]);

        $this->travel(-2)->days();
        $this->get('/form-sayfasi')->assertDontSee('method="post"', false);
        $this->travelBack();
        $this->page('Açık form', 'acik-form', ['form_id' => $form->id]);
        $this->get('/acik-form')->assertSee('data-form', false);

        $this->submit($form, ['alan_1' => 'ilk'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertSame(1, $form->refresh()->submissions);
        $this->submit($form, ['alan_1' => 'ikinci'])->assertSessionHas('form_status', [$form->id => 'closed']);
        $this->get('/acik-form')->assertSee('Kayıtlar doldu.')->assertDontSee('data-form', false);

        $form->update(['options' => ['closes_at' => now()->subMinute()->toDateTimeString()]]);
        $this->submit($form, ['alan_1' => 'geç'])->assertSessionHas('form_status', [$form->id => 'closed']);
        Mail::assertSentCount(1);
    }

    public function test_automatic_reply_and_thank_you_page(): void
    {
        $thanks = $this->page('Teşekkürler', 'tesekkurler');
        $form = $this->form([['type' => 'ad'], ['type' => 'eposta'], ['type' => 'uzun-metin']], ['reply_enabled' => true, 'success_page' => (string) $thanks->id, 'reply_text' => ['tr' => 'Formunuzu aldık.']]);
        $answers = ['alan_1' => 'SPAM ADI', 'alan_2' => 'ziyaretci@example.test', 'alan_3' => 'SPAM METNİ http://spam.example'];

        $this->submit($form, $answers)->assertRedirect('/tesekkurler');
        $reply = Mail::sent(FormReply::class)->sole();
        $this->assertTrue($reply->hasTo('ziyaretci@example.test') && $reply->hasReplyTo('alici@example.test'));
        $this->assertStringContainsString('Formunuzu aldık.', $reply->render());
        $this->assertStringNotContainsString('SPAM', $reply->render().$reply->envelope()->subject);

        // Adres yazılmadıysa yanıt da yoktur; yayından kalkan sayfaya yönlendirilmez.
        $thanks->update(['published' => false]);
        $this->submit($form, ['alan_3' => 'yalnızca metin yazdım'])->assertRedirect("/form-sayfasi#form-$form->id");
        Mail::assertSent(FormReply::class, 1);
    }

    public function test_newsletter_opt_in_reaches_the_service_only_when_ticked(): void
    {
        $fields = [['type' => 'ad'], ['type' => 'eposta', 'required' => true], ['type' => 'bulten', 'label' => ['tr' => 'Bülten istiyorum']]];
        $form = $this->form($fields);
        $this->get('/form-sayfasi')->assertDontSee('Bülten istiyorum');

        $this->publishSettings('entegrasyonlar', ['newsletter_provider' => 'mailerlite', 'mailerlite_list' => '42', 'mailerlite_key' => Secrets::store('entegrasyonlar', 'mailerlite_key', 'uydurma')]);
        $this->get('/form-sayfasi')->assertSee('Bülten istiyorum');
        $calls = [];
        $this->app->bind(Newsletter::class, function () use (&$calls) {
            return new class($calls) extends Newsletter
            {
                public function __construct(private array &$calls) {}

                public function enabled(): bool
                {
                    return true;
                }

                public function subscribe(string $email, string $person = ''): void
                {
                    $this->calls[] = [$email, $person];
                }
            };
        });

        $this->submit($form, ['alan_1' => 'Deniz', 'alan_2' => 'deniz@example.test'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertSame([], $calls);
        $this->submit($form, ['alan_1' => 'Deniz', 'alan_2' => 'deniz@example.test', 'alan_3' => '1'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertSame([['deniz@example.test', 'Deniz']], $calls);
        Http::assertNotSent(fn (Request $request) => true);
    }

    public function test_answers_are_neither_stored_nor_logged(): void
    {
        $form = $this->form([['type' => 'metin'], ['type' => 'eposta']], ['reply_enabled' => true]);
        Log::spy();
        $this->submit($form, ['alan_1' => 'ÇOK ÖZEL YANIT', 'alan_2' => 'ozel@example.test'])->assertSessionHas('form_status', [$form->id => 'sent']);

        Log::shouldNotHaveReceived('error');

        foreach (DB::select('show tables') as $table) {
            $name = array_values((array) $table)[0];
            $this->assertStringNotContainsString('ZEL YANIT', json_encode(DB::table($name)->get(), JSON_UNESCAPED_UNICODE), $name);
        }
    }

    public function test_every_template_opens_ready_in_all_languages(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        foreach (array_keys(Templates::NAMES) as $template) {
            $this->postJson('/admin/forms', ['title' => "Şablon $template", 'template' => $template, 'published' => false])->assertOk();
            $form = Form::query()->where('title', "Şablon $template")->sole();
            $this->assertSame($form->fields ?? [], json_decode($form->revisions->first()->payload, true)['repeaters']['fields'], $template);
            $this->assertStringNotContainsString('forms.', json_encode([$form->fields, $form->texts]));

            foreach (['tr', 'ar'] as $locale) {
                $this->assertCount(count($form->fields ?? []), $form->rows($locale), "$template $locale");
            }

            // Şablon, paneldeki doğrulamadan değiştirilmeden geçer.
            $this->putJson("/admin/forms/$form->id", ['title' => $form->title, 'published' => true, 'recipients' => 'a@example.test', 'repeaters' => ['fields' => $form->fields ?? []]])->assertOk();
            $this->get("/admin/forms/$form->id/edit")->assertOk();
        }

        $this->postJson('/admin/forms', ['title' => 'Uydurma', 'template' => 'yok'])->assertUnprocessable();
    }

    public function test_form_change_is_drafted_previewed_published_and_reverted(): void
    {
        $form = $this->form([['type' => 'metin', 'label' => ['tr' => 'Eski soru']]]);
        $this->actingAs($this->admin(), 'twill_users');
        $payload = fn (string $label, array $more = []) => $more + ['title' => $form->title, 'published' => true, 'recipients' => 'alici@example.test', 'max_submissions' => 5,
            'repeaters' => ['fields' => [['id' => 1, 'type' => 'puan', 'label' => ['tr' => $label], 'high' => 7]]]];

        $this->putJson("/admin/forms/$form->id", $payload('Yeni soru', ['cmsSaveType' => 'draft-revision']))->assertOk();
        $this->get('/form-sayfasi')->assertSee('Eski soru')->assertDontSee('Yeni soru');
        $this->putJson("/admin/forms/preview/$form->id", $payload('Yeni soru'))->assertOk()->assertSee('Yeni soru')->assertSee('7 / 7');
        $this->putJson("/admin/forms/$form->id", $payload('Yeni soru', ['cmsSaveType' => 'update']))->assertOk();
        $this->get('/form-sayfasi')->assertSee('Yeni soru')->assertDontSee('Eski soru');
        $this->assertSame(5, $form->refresh()->option('max_submissions'));

        $first = $form->revisions()->reorder('id')->first();
        $this->get("/admin/forms/restoreRevision/$form->id?revisionId=$first->id")->assertOk()->assertSee('Eski soru');
        $this->putJson("/admin/forms/$form->id", ['cmsSaveType' => 'restore', 'max_submissions' => null] + json_decode($first->payload, true))->assertOk();
        $this->get('/form-sayfasi')->assertSee('Eski soru')->assertDontSee('Yeni soru');
        $this->assertNull($form->refresh()->option('max_submissions'));
    }

    public function test_panel_rejects_a_form_that_cannot_work(): void
    {
        $form = $this->form([['type' => 'metin']]);
        $this->actingAs($this->admin(), 'twill_users');
        $save = fn (array $fields, array $more = []) => $this->putJson("/admin/forms/$form->id", $more + ['title' => 'Form', 'published' => true, 'recipients' => 'a@example.test', 'repeaters' => ['fields' => $fields]]);
        $refused = fn (string $key, array ...$input) => $this->assertArrayHasKey($key, $save(...$input)->assertUnprocessable()->json());
        $question = fn (int $id, array $more) => $more + ['id' => $id, 'type' => 'metin', 'label' => ['tr' => "Soru $id"]];

        $refused('repeaters.fields.0.choices.tr', [$question(1, ['type' => 'secim'])]);
        $refused('repeaters.fields.0.param', [$question(1, ['type' => 'gizli'])]);
        $refused('repeaters.fields.0.high', [$question(1, ['type' => 'olcek', 'low' => 0, 'high' => 1000000])]);
        $refused('repeaters.fields.0.type', [$question(1, ['type' => 'uydurma'])]);
        $refused('repeaters.fields.0.when_field', [$question(2, ['when_field' => '1', 'when_value' => 'x']), $question(1, [])]);
        $refused('repeaters.fields.1.when_value', [$question(1, []), $question(2, ['when_field' => '1', 'when_rule' => 'esit'])]);
        $save([$question(1, []), $question(2, ['when_field' => '1', 'when_rule' => 'dolu'])])->assertOk();
        $refused('closes_at', [$question(1, [])], ['opens_at' => '2030-02-01 10:00', 'closes_at' => '2030-01-01 10:00']);
        $refused('repeaters.fields', array_map(fn (int $id) => $question($id, []), range(1, Form::MAX_FIELDS + 1)));
    }

    public function test_panel_rejects_ranges_and_conditions_nobody_can_satisfy(): void
    {
        $form = $this->form([['type' => 'metin']]);
        $this->actingAs($this->admin(), 'twill_users');
        $question = fn (int $id, array $more) => $more + ['id' => $id, 'type' => 'metin', 'label' => ['tr' => "Soru $id"]];
        $save = fn (array ...$fields) => $this->putJson("/admin/forms/$form->id", ['title' => 'Form', 'published' => true, 'recipients' => 'a@example.test', 'repeaters' => ['fields' => $fields]]);

        $save($question(1, ['type' => 'olcek', 'low' => -1000000]))->assertUnprocessable();
        $save($question(1, ['type' => 'olcek', 'low' => 20]))->assertUnprocessable();
        $save($question(1, ['type' => 'sayi', 'low' => 20, 'high' => 10]))->assertUnprocessable();
        $save($question(1, ['type' => 'onay']), $question(2, ['when_field' => '1', 'when_rule' => 'esit', 'when_value' => 'Evet']))->assertUnprocessable();
        $save($question(1, ['type' => 'onay']), $question(2, ['when_field' => '1', 'when_rule' => 'dolu']))->assertOk();
        $save($question(1, ['type' => 'olcek', 'low' => 1]))->assertOk();

        // Sayıdan puana çevrilen soruda gizli kalan eski alt sınır yok sayılır.
        $save($question(1, ['type' => 'puan', 'low' => 18]))->assertOk();
        $this->assertSame([1, 5], [$form->refresh()->rows()[0]['low'], $form->rows()[0]['high']]);
    }

    public function test_sample_text_stays_text(): void
    {
        $this->form(array_map(fn (string $type) => ['type' => $type, 'placeholder' => ['tr' => '"><b data-x>'.$type]], ['metin', 'uzun-metin', 'adres']));
        $this->get('/form-sayfasi')->assertOk()->assertDontSee('<b data-x>', false)->assertSee('placeholder="&quot;&gt;&lt;b data-x&gt;metin"', false);
    }

    public function test_the_last_visitor_sees_the_success_text(): void
    {
        $form = $this->form([['type' => 'metin']], ['max_submissions' => 1, 'success' => ['tr' => 'Kaydınız alındı.'], 'closed' => ['tr' => 'Kayıtlar doldu.']]);
        $this->from('/form-sayfasi')->followingRedirects()->post("/form/$form->id", ['alan_1' => 'son'])->assertSee('Kaydınız alındı.')->assertDontSee('Kayıtlar doldu.')->assertDontSee('data-form ', false);
        $this->get('/form-sayfasi')->assertSee('Kayıtlar doldu.');
    }

    public function test_answers_follow_the_question_not_its_position(): void
    {
        $form = $this->form([['type' => 'metin', 'label' => ['tr' => 'Şehir']], ['type' => 'metin', 'label' => ['tr' => 'Meslek']]]);
        $form->update(['fields' => array_reverse($form->fields)]);
        $this->submit($form, ['alan_1' => 'İzmir', 'alan_2' => 'Marangoz'])->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertStringContainsString('Şehir: İzmir', $this->mailed());
    }

    public function test_answers_are_read_as_the_visitor_typed_them(): void
    {
        $form = $this->form([
            ['type' => 'web'],
            ['type' => 'metin', 'required' => true, 'when_field' => '1', 'when_rule' => 'esit', 'when_value' => 'ornek.org'],
            ['type' => 'adres', 'max' => 10],
            ['type' => 'guvenlik', 'choices' => ['tr' => 'dört']],
        ]);
        $answers = ['alan_1' => 'ornek.org', 'alan_3' => "1234\r\n56789", 'alan_4' => 'dört'];

        $this->submit($form, $answers)->assertSessionHasErrors(['alan_2'], errorBag: "form-$form->id")->assertSessionDoesntHaveErrors(['alan_1', 'alan_3'], errorBag: "form-$form->id");
        $this->submit($form, ['alan_4' => ['dizi']] + $answers)->assertRedirect()->assertSessionHasErrors(['alan_4'], errorBag: "form-$form->id");
        $this->submit($form, ['alan_2' => 'yanıt'] + $answers)->assertSessionHas('form_status', [$form->id => 'sent']);
        $this->assertStringContainsString('https://ornek.org', $this->mailed());
    }

    public function test_incomplete_attempts_do_not_use_up_the_sending_limit(): void
    {
        config(['site.contact.rate_limit' => 2]);
        $form = $this->form([['type' => 'metin', 'required' => true]]);

        foreach (range(1, 4) as $ignored) {
            $this->submit($form, ['alan_1' => ''])->assertSessionHasErrors(errorBag: "form-$form->id");
        }

        $this->submit($form, ['alan_1' => 'bir'])->assertRedirect();
        $this->submit($form, ['alan_1' => 'iki'])->assertRedirect();
        $this->submit($form, ['alan_1' => 'üç'])->assertTooManyRequests();
    }

    public function test_the_last_place_is_given_once_and_returned_when_undelivered(): void
    {
        $form = $this->form([['type' => 'metin']], ['options' => ['max_submissions' => 1]]);
        $late = Form::query()->find($form->id);

        $this->assertSame([true, false], [$form->reserveSubmission(), $late->reserveSubmission()]);
        $form->releaseSubmission();
        $this->assertTrue($late->reserveSubmission());
    }

    public function test_copy_is_a_draft_with_its_own_counter_and_needs_permission(): void
    {
        $form = $this->form([['type' => 'metin']]);
        $this->assertTrue($form->reserveSubmission());

        $this->actingAs($this->editor(), 'twill_users');
        $this->putJson("/admin/forms/duplicate/$form->id")->assertForbidden();
        $this->postJson('/admin/forms', ['title' => 'Yetkisiz', 'template' => 'teklif'])->assertForbidden();

        $this->actingAs($this->admin(), 'twill_users');
        $this->putJson("/admin/forms/duplicate/$form->id")->assertOk();
        $copy = Form::query()->latest('id')->first();
        $this->assertSame(['Deneme formu (kopya)', false, 0], [$copy->title, (bool) $copy->published, $copy->submissions]);
        $this->assertSame($form->fields, $copy->fields);
        $this->assertSame(1, $form->refresh()->submissions);
    }

    public function test_form_block_shows_each_published_form_once(): void
    {
        $form = $this->form([['type' => 'metin', 'label' => ['tr' => 'Bloktaki soru']]]);
        $this->page('Bloklu', 'bloklu', ['form_id' => $form->id, 'blocks' => [$this->block(1, 'form', ['form' => $form->id]), $this->block(2, 'form', ['form' => $form->id])]]);

        $this->showAssets();
        $html = $this->get('/bloklu')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, "id=\"form-$form->id\""));
        $this->assertMatchesRegularExpression('#<script[^>]+nonce="[^"]+"[^>]*tools/form\.js|<script[^>]+tools/form\.js[^>]*nonce="#', $html);

        $form->update(['published' => false]);
        $this->get('/bloklu')->assertOk()->assertDontSee('Bloktaki soru')->assertDontSee('tools/form.js', false);
    }

    public function test_every_field_type_is_drawn_with_its_own_control(): void
    {
        $this->publishSettings('entegrasyonlar', ['newsletter_provider' => 'mailerlite', 'mailerlite_list' => '42', 'mailerlite_key' => Secrets::store('entegrasyonlar', 'mailerlite_key', 'uydurma')]);
        $form = $this->form(array_map(fn (FormFieldType $type) => ['type' => $type->value, 'choices' => ['tr' => "Bir\nİki"], 'param' => 'x'], FormFieldType::cases()));
        $html = $this->get('/form-sayfasi')->assertOk()->getContent();

        foreach ($form->inputs() as $input) {
            $this->assertMatchesRegularExpression('/name="'.$input['name'].'(\[\])?"/', $html, $input['type']->value);
        }

        preg_match_all('/\sid="([^"]+)"/', $html, $ids);
        $this->assertSame($ids[1], array_values(array_unique($ids[1])));
    }
}
