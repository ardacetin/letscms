<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesContent;
use Tests\TestCase;

class RedirectTest extends TestCase
{
    use MakesContent;

    public function test_chain_is_resolved_in_a_single_301(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->redirectRule('/en-eski', '/eski');
        $this->redirectRule('/eski', '/hakkimizda');
        $this->redirectRule('/pasif', '/hakkimizda', published: false);

        $this->get('/en-eski')->assertStatus(301)->assertRedirect('/hakkimizda');
        $this->get('/eski')->assertStatus(301)->assertRedirect('/hakkimizda');
        $this->get('/pasif')->assertNotFound();
    }

    public function test_unsafe_records_in_the_database_are_ignored(): void
    {
        $this->redirectRule('/a', '/b');
        $this->redirectRule('/b', '/a');
        $this->redirectRule('/disari', 'https://kotu.example');
        $this->redirectRule('/panele', '/admin/users');
        $this->redirectRule('/admin/gizli', '/a');

        foreach (['/a', '/b', '/disari', '/panele', '/admin/gizli'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public static function rejected(): array
    {
        return [
            'dış hedef' => ['/x', 'https://kotu.example/a', 'to_path'],
            'protokolsüz dış hedef' => ['/x', '//kotu.example', 'to_path'],
            'betik' => ['/x', 'javascript:alert(1)', 'to_path'],
            'panel kaynağı' => ['/admin/x', '/hakkimizda', 'from_path'],
            'panel hedefi' => ['/x', '/ADMIN', 'to_path'],
            'kendine dönen' => ['/x', '/x/', 'to_path'],
            'dolaylı döngü' => ['/c', '/a', 'to_path'],
            'yayındaki sayfa' => ['/hakkimizda', '/a', 'from_path'],
            'ikinci kez' => ['/a', '/hakkimizda', 'from_path'],
        ];
    }

    #[DataProvider('rejected')]
    public function test_panel_rejects_unsafe_rules(string $from, string $to, string $field): void
    {
        $this->page('Hakkımızda', 'hakkimizda');
        $this->redirectRule('/a', '/b');
        $this->redirectRule('/b', '/c');

        $this->actingAs($this->admin(), 'twill_users')
            ->postJson('/admin/redirects', ['from_path' => $from, 'to_path' => $to, 'published' => true])
            ->assertUnprocessable()
            ->assertJsonStructure([$field]);

        $this->assertDatabaseCount('redirects', 2);
    }

    public function test_panel_normalizes_and_saves_a_valid_rule(): void
    {
        $this->page('Hakkımızda', 'hakkimizda');

        $this->actingAs($this->admin(), 'twill_users')
            ->postJson('/admin/redirects', ['from_path' => 'kurumsal/biz-kimiz/', 'to_path' => 'hakkimizda', 'published' => true])
            ->assertOk();

        $this->get('/kurumsal/biz-kimiz')->assertStatus(301)->assertRedirect('/hakkimizda');
    }
}
