<?php

namespace Tests\Feature;

use App\Design\SiteDesign;
use App\Entries\Types;
use App\Models\Article;
use App\Models\Form;
use App\Models\Page;
use App\Panel\EditGuard;
use App\Repositories\ArticleRepository;
use App\Repositories\FormRepository;
use App\Repositories\PageRepository;
use App\Repositories\SettingSectionRepository;
use App\Repositories\TypeRepository;
use App\Settings\Field;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Tests\Support\ChoosesDesigns;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Seçilen kayıt silindiğinde panel formu kilitlenmez; eşzamanlı kayıt sessizce ezilmez. */
class DeletedChoicesTest extends TestCase
{
    use ChoosesDesigns;
    use MakesContent;
    use ManagesSettings;

    /** @return array<string, mixed> panel formunun açılırken aldığı değerler, kayıt biçiminde */
    private function opened(string $section): array
    {
        $settings = app(Settings::class);
        $definition = app(SectionRegistry::class)->find($section);
        $content = $settings->draft($section) ?? $settings->live($section);
        $fields = app(SettingSectionRepository::class)->formFields($definition, $content);

        return collect($definition->fields())->filter(fn (Field $field) => in_array($field->type, ['select', 'choices'], true))
            ->map(fn (Field $field) => $fields[Field::input($field->name)])->all();
    }

    public function test_settings_can_be_saved_after_a_chosen_record_is_deleted(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $type = app(TypeRepository::class)->create(['title' => 'Projeler', 'published' => true]);
        $pages = [$this->page('Bir', 'bir'), $this->page('İki', 'iki')];
        $this->publishSettings('duyuru', ['scope' => 'dahil', 'scope_types' => ['tur-'.$type->id], 'scope_pages' => array_map(fn (Page $page) => (string) $page->id, $pages), 'link_page' => (string) $pages[0]->id]);
        $pages[0]->delete();
        $type->delete();
        app()->forgetInstance(Types::class);

        $opened = $this->opened('duyuru');
        $this->assertSame([[], [(string) $pages[1]->id], ''], [$opened['scope_types'], $opened['scope_pages'], $opened['link_page']]);
        $this->save('duyuru', $opened)->assertOk();

        $categories = array_values(array_filter(app(Settings::class)->live('gizlilik')['categories'], fn (array $row) => $row['slug'] !== 'pazarlama'));
        $this->publishSettings('gizlilik', ['categories' => $categories]);
        $this->assertSame(['analitik'], $this->opened('entegrasyonlar')['gtm_categories']);
        $this->save('entegrasyonlar', $this->opened('entegrasyonlar') + ['search_own' => true])->assertOk();
    }

    public function test_a_menu_row_whose_page_is_gone_is_the_one_reported(): void
    {
        [$kept, $gone] = [$this->page('Kalan', 'kalan'), $this->page('Giden', 'giden')];
        $row = fn (Page $page) => ['level' => '0', 'page' => (string) $page->id, 'file' => '', 'url' => '', 'label' => ['tr' => (string) $page->title]];
        $this->publishSettings('menuler', ['header' => [$row($kept), $row($gone)]]);
        $gone->delete();

        $rows = app(SectionRegistry::class)->find('menuler')->fields()['header']->known(app(Settings::class)->live('menuler')['header']);
        $this->assertSame([(string) $kept->id, ''], array_column($rows, 'page'));
        $this->actingAs($this->admin(), 'twill_users');
        $errors = $this->save('menuler', ['header' => $rows])->assertUnprocessable()->json();
        $this->assertSame(['repeaters.header.1.page'], array_keys($errors));
    }

    public function test_content_opens_without_deleted_choices(): void
    {
        $form = app(FormRepository::class)->create(['title' => 'Eski form', 'published' => true]);
        $target = $this->page('Teşekkürler', 'tesekkurler');
        $page = $this->page('Liste', 'liste', ['form_id' => $form->id, 'card_design' => 'card-silinmis']);
        $article = $this->article('Haber', 'haber', ['category' => 'silinmis']);
        $other = app(FormRepository::class)->create(['title' => 'Yeni form', 'published' => true]);
        app(FormRepository::class)->update($other->id, ['title' => 'Yeni form', 'success_page' => (string) $target->id]);
        Form::query()->find($form->id)->delete();
        $target->delete();

        $fields = app(PageRepository::class)->getFormFields(Page::query()->find($page->id));
        $this->assertSame([null, SiteDesign::SITE_DEFAULT], [$fields['form_id'], $fields['card_design']]);
        $this->assertNull(app(ArticleRepository::class)->getFormFields(Article::query()->find($article->id))['category']);
        $this->assertSame('', app(FormRepository::class)->getFormFields(Form::query()->find($other->id))['success_page']);
    }

    public function test_the_design_builder_does_not_overwrite_a_newer_theme(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $html = $this->get('/admin/tasarim-kutuphanesi/sayfa')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#action="([^"]*acilis=[^"]+)"#', $html, $match));
        $choice = ['kimlik' => 'site', 'header' => 'header-mega', 'yayinla' => 1];

        $this->publishSettings('gorunum', ['header' => 'header-newspaper']);
        EditGuard::expire(['ayar:gorunum']);
        $this->post($match[1], $choice)->assertSessionHasErrors('kimlik');
        $this->assertSame('header-newspaper', app(Settings::class)->live('gorunum')['header']);
    }

    public function test_the_same_password_is_not_a_new_change(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $values = ['mailerlite_key' => 'deneme-anahtari-1234'];
        $this->save('entegrasyonlar', $values)->assertOk();
        $this->save('entegrasyonlar', $values)->assertOk();
        $this->assertSame(1, DB::table('setting_secrets')->where('field', 'mailerlite_key')->count());
    }
}
