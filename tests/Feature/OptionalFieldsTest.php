<?php

namespace Tests\Feature;

use App\Settings\Field;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Zorunlu olmayan hiçbir alan kaydı veya yayını durdurmaz. */
class OptionalFieldsTest extends TestCase
{
    use MakesContent, ManagesSettings;

    public function test_every_settings_section_is_published_with_all_optional_fields_blank_and_every_switch_on(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $this->page('Ana sayfa', 'ana-sayfa', ['template' => 'home'], ['tr', 'en']);

        foreach (app(SectionRegistry::class)->all() as $key => $section) {
            $blank = collect($section->fields())
                ->reject(fn (Field $field) => in_array('required', $field->rules, true) || in_array($field->name, ['maintenance', 'categories', 'inventory'], true))
                ->map(fn (Field $field) => match ($field->type) {
                    'toggle' => true,
                    'choices', 'repeater', 'media' => [],
                    default => $field->translatable ? ['tr' => '', 'en' => ''] : null,
                })->all();

            $response = $this->save($key, $blank, type: 'yayinla')->assertOk();
            $this->assertNotSame('error', $response->json('variant'), $key);
            $this->assertNull(app(Settings::class)->draft($key), "$key yayımlanmadı: ".$response->getContent());
            $this->get('/')->assertOk();
        }
    }

    /** Seçim alanları panelde açılınca bir değer taşır; her seçenek eksik bilgiyle de yayımlanabilmeli. */
    public function test_choosing_any_option_never_demands_other_fields(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        foreach (['entegrasyonlar' => 'newsletter_provider', 'eposta' => 'provider', 'yapay-zeka' => 'provider', 'duyuru' => 'scope'] as $key => $name) {
            foreach (array_keys(app(SectionRegistry::class)->find($key)->fields()[$name]->options()) as $option) {
                $this->save($key, [$name => $option], type: 'yayinla')->assertOk()->assertJsonMissingPath('redirect');
                $this->assertSame($option, app(Settings::class)->live($key)[$name]);
            }
        }
    }

    public function test_a_blank_category_address_is_made_from_its_name(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $name = fn (string $text) => ['name' => ['tr' => $text], 'slug' => null];

        $this->save('icerik', ['categories' => [$name('Etkinlik Günlüğü'), $name('Etkinlik günlüğü'), ['name' => ['tr' => 'Duyuru'], 'slug' => 'kendi-adim']]], type: 'yayinla')->assertOk();
        $this->assertSame(['etkinlik-gunlugu', 'etkinlik-gunlugu-2', 'kendi-adim'], array_column(app(Settings::class)->live('icerik')['categories'], 'slug'));

        $this->save('icerik', ['categories' => [$name('')]])->assertUnprocessable();
    }

    public function test_an_entries_block_without_a_type_does_not_block_the_page(): void
    {
        $this->actingAs($this->admin(), 'twill_users');
        $page = $this->page('Deneme', 'deneme');

        $this->putJson("/admin/pages/$page->id", [
            'title' => ['tr' => 'Deneme'], 'slug' => ['tr' => 'deneme'], 'template' => 'standard', 'published' => true, 'languages' => [['value' => 'tr', 'published' => true]],
            'blocks' => [$this->block(1, 'entries', ['count' => 6])],
        ])->assertOk();
        $this->get('/deneme')->assertOk();
    }
}
