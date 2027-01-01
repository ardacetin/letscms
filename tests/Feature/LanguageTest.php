<?php

namespace Tests\Feature;

use App\Mail\FormMessage;
use App\Models\Form;
use App\Settings\Publisher;
use App\Settings\Settings;
use App\Site\Languages;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Panelden açılan dillerin sitenin her yerinde geçerli olması. */
class LanguageTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    private const ALL = ['tr', 'en', 'de', 'fr', 'es', 'ru', 'ar'];

    /** @param array<string, string> $titles dil => başlık */
    private function translated(array $titles, array $fields = [])
    {
        $languages = array_map(fn (string $code) => ['value' => $code, 'published' => isset($titles[$code])], self::ALL);

        return $this->page('', '', ['title' => $titles, 'slug' => [], 'languages' => $languages] + $fields);
    }

    public function test_every_language_file_is_complete(): void
    {
        $flat = fn (string $code) => collect(['site', 'types'])->flatMap(fn (string $file) => Arr::dot(require lang_path("$code/$file.php"), "$file."));
        $marks = fn (string $text) => collect(preg_match_all('/(?<![a-z]):[a-z]+|\{[a-z]+\}/', $text, $found) ? $found[0] : [])->sort()->values()->all();
        $source = $flat('tr');
        $this->assertEqualsCanonicalizing(self::ALL, array_keys(Languages::available()));

        foreach (self::ALL as $code) {
            $texts = $flat($code);
            $this->assertSame([], $source->keys()->diff($texts->keys())->all(), "$code dosyasında eksik metin var.");
            $this->assertSame([], $texts->keys()->diff($source->keys())->all(), "$code dosyasında fazla metin var.");
            $source->each(fn (string $text, string $key) => $this->assertSame($marks($text), $marks($texts[$key]), "$code: $key"));
            $this->assertMatchesRegularExpression('/^[a-z]+$/', $texts['site.news_base']);

            foreach (['accepted', 'email', 'in', 'max.string', 'min.string', 'not_regex', 'regex', 'required', 'string'] as $rule) {
                $this->assertTrue(trans()->hasForLocale("validation.$rule", $code), "$code: validation.$rule");
            }
        }
    }

    public function test_language_is_opened_from_the_panel_with_draft_preview_publish_and_revert(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home']);
        $this->draftSettings('genel', ['languages' => ['tr', 'ar'], 'default_locale' => 'ar']);
        $this->get('/')->assertOk()->assertSee('<html lang="tr"', false);
        $this->get('/admin/onizleme/tr')->assertOk()->assertSee('<html lang="tr"', false);
        $this->draftSettings('genel', ['default_locale' => 'tr']);

        app(Publisher::class)->publish(['genel']);
        $this->translated(['tr' => 'Hakkımızda', 'ar' => 'من نحن']);
        $this->get('/ar/'.$this->slug('ar'))->assertOk()->assertSee('dir="rtl"', false);

        app(Publisher::class)->restoreVersion('genel', 1);
        app(Publisher::class)->publish(['genel']);
        $this->get('/ar/'.$this->slug('ar'))->assertNotFound();
        $this->assertDatabaseHas('page_translations', ['locale' => 'ar', 'title' => 'من نحن']);
    }

    public function test_opened_languages_reach_addresses_menus_seo_and_sitemap(): void
    {
        $this->publishSettings('genel', ['languages' => self::ALL]);
        $this->translated(['tr' => 'Hakkımızda', 'de' => 'Über uns', 'ru' => 'О нас', 'ar' => 'من نحن']);

        $german = $this->get('/de/'.$this->slug('de'))->assertOk()->assertSee('<html lang="de" dir="ltr">', false)
            ->assertSee('Zum Inhalt springen')->assertSee('Cookie-Einstellungen')->assertSee('content="de_DE"', false)
            ->assertSee('og:locale:alternate" content="ar_AR"', false)->assertSee('hreflang="ru"', false)->assertDontSee('hreflang="fr"', false);

        foreach (['Türkçe', 'Deutsch', 'Русский', 'العربية'] as $name) {
            $german->assertSee($name);
        }

        $this->get('/ru/'.$this->slug('ru'))->assertOk()->assertSee('Перейти к содержанию');
        $this->get('/ar/yok')->assertNotFound()->assertSee('dir="rtl"', false)->assertSee('الصفحة غير موجودة');
        $this->get('/sitemap.xml')->assertSee('/ar/'.$this->slug('ar'))->assertSee('/ru/'.$this->slug('ru'));
    }

    public function test_news_addresses_and_dates_follow_the_language(): void
    {
        $this->publishSettings('genel', ['languages' => self::ALL]);
        $this->article('Haber', 'haber', ['title' => ['tr' => 'Haber', 'fr' => 'Nouvelle'], 'slug' => ['tr' => 'haber', 'fr' => 'nouvelle'],
            'publish_start_date' => '2026-03-15 09:00:00', 'languages' => array_map(fn (string $code) => ['value' => $code, 'published' => in_array($code, ['tr', 'fr'], true)], self::ALL)]);

        $this->get('/fr/actualites/nouvelle')->assertOk()->assertSee('15 mars 2026');
        $this->get('/haberler/haber')->assertOk()->assertSee('15 Mart 2026');
    }

    public function test_texts_saved_before_a_language_was_opened_are_completed_but_cleared_ones_stay_empty(): void
    {
        DB::table('setting_sections')->updateOrInsert(['key' => 'gizlilik'], ['live' => json_encode([
            'title' => ['tr' => 'Kendi başlığımız', 'en' => ''], 'accept' => ['tr' => 'Tamam'], 'link' => ['tr' => '', 'en' => ''],
            'categories' => [['id' => 1, 'slug' => 'zorunlu', 'name' => ['tr' => 'Şart olanlar'], 'text' => ['tr' => 'x'], 'basis' => []]],
        ]), 'version' => 1]);
        app(Settings::class)->reload();
        $privacy = app(Settings::class)->section('gizlilik');

        $this->assertSame('Kendi başlığımız', $privacy['title']['tr']);
        $this->assertSame('', $privacy['title']['en']);
        $this->assertSame('Ihre Cookie-Auswahl', $privacy['title']['de']);
        $this->assertSame('', implode($privacy['link']));
        $this->assertSame('Şart olanlar', $privacy['categories'][0]['name']['tr']);
        $this->assertSame('Notwendig', $privacy['categories'][0]['name']['de']);
        $this->assertSame([], $privacy['categories'][0]['basis']);
    }

    public function test_form_speaks_the_visitors_language_and_the_mail_speaks_the_sites(): void
    {
        Mail::fake();
        $this->publishSettings('genel', ['languages' => self::ALL, 'phone' => '+90 212 555 11 22']);
        $form = Form::query()->sole();
        $form->update(['fields' => [
            ['id' => 1, 'type' => 'ad', 'label' => ['tr' => 'Adınız', 'ar' => 'اسمك'], 'required' => true],
            ['id' => 2, 'type' => 'liste', 'label' => ['tr' => 'Konu', 'ar' => 'الموضوع'], 'choices' => ['tr' => "Öneri\nŞikâyet", 'ar' => "اقتراح\nشكوى"], 'required' => true],
            ['id' => 3, 'type' => 'onay', 'label' => ['tr' => 'Okudum', 'ar' => 'قرأت'], 'required' => true],
        ]]);
        $this->translated(['tr' => 'İletişim', 'ar' => 'اتصل بنا'], ['template' => 'contact', 'form_id' => $form->id]);
        $url = '/ar/'.$this->slug('ar');

        $this->get($url)->assertOk()->assertSee('<bdi dir="ltr">+90 212 555 11 22</bdi>', false)->assertSee('اسمك')->assertSee('شكوى')->assertSee('أرسل الرسالة');
        $this->from($url)->followingRedirects()->post("/form/$form->id", ['locale' => 'ar', 'alan_1' => '', 'alan_2' => 'شكوى'])
            ->assertSee('حقل «اسمك» مطلوب.')->assertDontSee('validation.');

        $this->post("/form/$form->id", ['locale' => 'ar', 'alan_1' => 'سارة', 'alan_2' => 'شكوى', 'alan_3' => '1'])->assertSessionHas('form_status');
        Mail::assertSent(FormMessage::class, function (FormMessage $mail) {
            $text = $mail->render();

            return str_contains($text, 'Adınız: سارة') && str_contains($text, 'Konu: Şikâyet') && str_contains($text, 'Okudum: Evet')
                && str_contains($text, 'Ziyaretçinin dili: العربية') && str_contains($text, 'formu dolduruldu');
        });
    }

    public function test_language_prefix_never_hides_a_page(): void
    {
        $this->page('Almanya', 'de');
        $this->get('/de')->assertOk()->assertSee('Almanya');

        $this->expectException(ValidationException::class);
        $this->publishSettings('genel', ['languages' => ['tr', 'de']]);
    }

    private function slug(string $locale): string
    {
        $slug = DB::table('page_slugs')->where(['locale' => $locale, 'active' => true])->value('slug');
        $this->assertMatchesRegularExpression('/^[a-z0-9-]{2,}$/', (string) $slug);

        return $slug;
    }
}
