<?php

namespace Tests\Feature;

use A17\Twill\View\Components\Navigation\NavigationLink;
use App\Panel\Look;
use App\Panel\Navigation;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

class PanelLookTest extends TestCase
{
    use MakesContent, ManagesSettings;

    public function test_panel_takes_the_published_brand_colour(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        $this->draftSettings('gorunum', ['color-brand' => '#7a1f4b', 'color-on-brand' => '#ffffff']);
        $this->get('/admin')->assertOk()->assertDontSee('#7a1f4b', false);

        $this->publishSettings('gorunum', ['color-brand' => '#7a1f4b', 'color-on-brand' => '#ffffff']);
        $this->get('/admin')->assertSee(':root{--marka:#7a1f4b;--marka-yazi:#ffffff}', false);
    }

    public function test_unreadable_brand_colour_is_not_used_in_the_panel(): void
    {
        $look = app(Settings::class)->live('gorunum');
        $settings = $this->mock(Settings::class);
        $settings->shouldReceive('live')->with('gorunum')->andReturn(['color-brand' => '#ffe45c', 'color-on-brand' => '#1a1a1a'] + $look);

        $this->assertSame(':root{--marka:#1d2126;--marka-yazi:#ffffff}', (new Look($settings))->css());
    }

    public function test_menu_opens_only_the_current_section(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        $menu = fn (string $url) => str($this->get($url)->assertOk()->getContent())->between('<nav class="header__nav"', '</nav>');

        $this->assertStringContainsString('aria-current="page">Sayfalar</a>', $menu('/admin/pages'));
        $this->assertStringNotContainsString('Yedekler', $menu('/admin/pages'));
        $this->assertStringContainsString('aria-current="page">Yedekler</a>', $menu('/admin/yedekler'));
        $this->assertStringContainsString('aria-current="page">E-posta gönderimi</a>', $menu('/admin/ayarlar/eposta'));
        $this->assertStringContainsString('aria-current="page">E-posta gönderimi</a>', $menu('/admin/ayarlar/eposta/yayin'));
    }

    public function test_menu_lists_every_settings_section_once_and_only_what_the_user_may_open(): void
    {
        $this->actingAs($this->admin(), 'twill_users')->get('/admin')->assertOk();
        $links = collect(app(Navigation::class)->groups)->flatten()
            ->flatMap(fn (NavigationLink $link) => $link->getChildren() ?: [$link])->map(fn (NavigationLink $link) => $link->render()->getData()['href']);

        foreach (app(SectionRegistry::class)->all() as $key => $section) {
            $this->assertCount(1, $links->filter(fn (string $href) => str_ends_with($href, "/admin/ayarlar/$key")), $key);
        }

        $this->assertArrayNotHasKey('Diğer', app(Navigation::class)->groups);

        $this->actingAs($this->editor(), 'twill_users')->get('/admin')->assertOk()->assertSee('Haberler ve duyurular')
            ->assertDontSee('/admin/ayarlar/genel', false)->assertDontSee('id="header__item-2"', false);
    }

    public function test_every_settings_group_says_where_its_fields_appear(): void
    {
        $this->actingAs($this->admin(), 'twill_users');

        foreach (app(SectionRegistry::class)->all() as $key => $section) {
            $groups = (fn () => $this->groups())->call($section);
            $places = (fn () => $this->places())->call($section);

            $this->assertSame([], array_diff(array_keys($places), array_keys($groups)), $key);

            if ($key !== 'yetkiler') {
                $this->assertSame([], array_diff(array_keys($groups), array_keys($places)), $key);
            }

            $this->assertSame(count($groups), substr_count($this->get("/admin/ayarlar/$key")->assertOk()->getContent(), 'data-grup='), $key);
        }
    }

    public function test_overview_offers_recent_content_by_permission(): void
    {
        $page = $this->page('Atölye takvimi', 'atolye-takvimi');

        $this->actingAs($this->editor(), 'twill_users')->get('/admin')->assertOk()
            ->assertSee('Sayfa ekle')->assertSee('Atölye takvimi')->assertSee("/admin/pages/$page->id/edit", false);
    }
}
