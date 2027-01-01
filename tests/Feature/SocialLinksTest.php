<?php

namespace Tests\Feature;

use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Sosyal hesap bağlantılarının isim, logo ve renk seçimi. */
class SocialLinksTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    public function test_logo_and_colour_are_chosen_in_the_panel(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->actingAs($this->admin(), 'twill_users');
        $accounts = ['instagram_url' => 'https://www.instagram.com/ornek', 'x_url' => 'https://x.com/ornek', 'youtube_url' => 'https://www.youtube.com/@ornek'];
        $this->publishSettings('genel', $accounts);
        $links = function (string $path = '/hakkimizda'): string {
            preg_match('#<nav aria-label="Sosyal medya".*?</nav>#s', (string) $this->get($path)->assertOk()->getContent(), $match);

            return $match[0] ?? '';
        };

        $this->assertStringContainsString('Instagram', $links());
        $this->assertStringNotContainsString('<svg', $links());

        // Taslak yalnızca önizlemede görünür.
        $this->save('genel', ['social_style' => 'logo'])->assertOk();
        $this->assertStringNotContainsString('<svg', $links());

        $this->publishSettings('genel', $accounts + ['social_style' => 'logo']);
        $html = $links();
        $this->assertSame(3, substr_count($html, '<svg'));
        $this->assertSame(3, substr_count($html, 'class="sr-only"'));
        $this->assertSame(3, substr_count($html, 'fill="currentColor"'));
        $this->assertStringContainsString('href="https://x.com/ornek"', $html);

        $this->publishSettings('genel', $accounts + ['social_style' => 'both', 'social_color' => 'original']);
        $html = $links();
        $this->assertStringNotContainsString('sr-only', $html);
        $this->assertStringContainsString('fill="#f00"', $html);
        $this->assertStringContainsString('<linearGradient', $html);
        // X'in logosu koyu zeminde kaybolmasın diye yazının rengindedir.
        $this->assertSame(1, substr_count($html, 'fill="currentColor"'));

        $this->save('genel', ['social_style' => 'uydurma'])->assertUnprocessable();
    }
}
