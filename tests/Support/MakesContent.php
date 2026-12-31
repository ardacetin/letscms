<?php

namespace Tests\Support;

use A17\Twill\Models\User;
use App\Models\Article;
use App\Models\Page;
use App\Models\Redirect;
use App\Repositories\ArticleRepository;
use App\Repositories\PageRepository;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/** Testlerin içerik kaydetmek için panelle aynı depoları kullanmasını sağlar. */
trait MakesContent
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;

    /** @param list<string> $languages yayında olan diller */
    protected function page(string $title, string $slug, array $fields = [], array $languages = ['tr']): Page
    {
        return app(PageRepository::class)->create($this->fields($title, $slug, $fields, $languages))->refresh();
    }

    protected function article(string $title, string $slug, array $fields = [], array $languages = ['tr']): Article
    {
        return app(ArticleRepository::class)->create($this->fields($title, $slug, $fields + [
            'type' => 'news',
            'publish_start_date' => now()->subDay(),
        ], $languages))->refresh();
    }

    protected function redirectRule(string $from, string $to, bool $published = true): Redirect
    {
        return Redirect::query()->create(['from_path' => $from, 'to_path' => $to, 'published' => $published]);
    }

    private function fields(string $title, string $slug, array $fields, array $languages): array
    {
        return array_replace([
            'title' => ['tr' => $title],
            'slug' => ['tr' => $slug],
            'published' => true,
            'languages' => array_map(
                fn (string $locale) => ['value' => $locale, 'published' => in_array($locale, $languages, true)],
                ['tr', 'en'],
            ),
        ], $fields);
    }

    protected function textBlock(int $id, string $text): array
    {
        return $this->block($id, 'richtext', ['text' => ['tr' => "<p>$text</p>"]]);
    }

    protected function block(int $id, string $type, array $content): array
    {
        return [
            // Panel yeni bloğa zaman damgası verir; küçük sayı veritabanındaki başka bir blokla çakışabilir.
            'id' => 1_700_000_000_000 + $id,
            'type' => 'a17-block-app-'.$type,
            'editor_name' => 'default',
            'content' => $content,
            'medias' => [],
            'browsers' => [],
            'blocks' => [],
        ];
    }

    protected function editor(): User
    {
        return $this->user('PUBLISHER');
    }

    protected function admin(): User
    {
        return $this->user('SUPERADMIN');
    }

    private function user(string $role): User
    {
        $user = new User;
        $user->fill([
            'name' => $role,
            'email' => strtolower($role).'@example.test',
            'role' => $role,
            'language' => 'tr',
            'published' => true,
        ]);
        $user->registered_at = now();
        $user->password = bcrypt(str()->random(20));
        $user->save();

        return $user;
    }
}
