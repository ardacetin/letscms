<?php

namespace Tests\Feature;

use App\Panel\Look;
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

        $this->assertStringContainsString('aria-current="page" >Sayfalar</a>', $menu('/admin/pages'));
        $this->assertStringContainsString('Haberler ve duyurular', $menu('/admin/pages'));
        $this->assertStringNotContainsString('Haberler ve duyurular', $menu('/admin/gecmis'));
    }

    public function test_overview_offers_recent_content_by_permission(): void
    {
        $page = $this->page('Atölye takvimi', 'atolye-takvimi');

        $this->actingAs($this->editor(), 'twill_users')->get('/admin')->assertOk()
            ->assertSee('Sayfa ekle')->assertSee('Atölye takvimi')->assertSee("/admin/pages/$page->id/edit", false);
    }
}
