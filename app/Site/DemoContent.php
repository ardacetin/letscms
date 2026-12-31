<?php

namespace App\Site;

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Models\Media;
use A17\Twill\Repositories\MediaRepository;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Article;
use App\Models\Page;
use App\Models\Redirect;
use App\Repositories\ArticleRepository;
use App\Repositories\PageRepository;
use App\Repositories\RedirectRepository;
use App\Settings\Installer;
use App\Settings\Publisher;
use App\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * resources/sites/<key>/demo/content.php dosyasını Twill depoları üzerinden
 * kaydeder. Var olan kayıtları (silinmiş veya adresi değişmiş olsa da) ne
 * günceller ne çoğaltır.
 */
class DemoContent
{
    private string $images;

    /** @var array<string, int> demo anahtarı => sayfa kimliği */
    private array $pageIds = [];

    /** Panel gibi, henüz kaydı olmayan bloklara geçici ve büyük bir sayı verir. */
    private int $blockId = 1_000_000_000_000;

    public function __construct(
        private readonly PageRepository $pages,
        private readonly ArticleRepository $articles,
        private readonly RedirectRepository $redirects,
        private readonly Settings $settings,
        private readonly Publisher $publisher,
        private readonly MediaRepository $medias,
    ) {}

    /** @return array<string, int> yeni kayıt sayıları */
    public function load(array $content, string $images): array
    {
        $this->images = $images;

        // Panelde bunu denetleyici yapar: blok içi tekrarlı alanları tanıtır.
        TwillBlocks::discoverDynamicRepeaters(TwillBlocks::getBlocks());

        return DB::transaction(fn () => [
            'Site ayarları' => $this->loadSettings($content['settings'] ?? []),
            'Sayfalar' => $this->loadRecords($this->pages, Page::class, $content['pages'] ?? []),
            'Haberler ve duyurular' => $this->loadRecords($this->articles, Article::class, $content['articles'] ?? []),
            'Menüler' => $this->loadMenus($content['menus'] ?? []),
            'Yönlendirmeler' => $this->loadRedirects($content['redirects'] ?? []),
        ]);
    }

    /** Panelden yayımlanmış ayarın üzerine yazılmaz. */
    private function loadSettings(array $fields): int
    {
        app(Installer::class)->run();

        if ($this->settings->version('genel') > 1) {
            return 0;
        }

        $medias = $this->mediaFields($fields['medias'] ?? []);
        unset($fields['medias']);

        $this->publish('genel', $fields + array_diff_key($medias, ['share' => 1]));
        $this->publish('seo', array_intersect_key($medias, ['share' => 1]));

        return 1;
    }

    private function publish(string $section, array $values): void
    {
        $this->publisher->saveDraft($section, $values + $this->settings->live($section));
        $this->publisher->publish([$section], 'Örnek içerik');
    }

    private function loadRecords(ModuleRepository $repository, string $model, array $records): int
    {
        $new = [];

        // Bloklar birbirine bağlantı verebildiği için önce bütün kayıtlar açılır.
        foreach ($records as $key => $record) {
            $existing = $model::withTrashed()
                ->whereHas('slugs', fn ($query) => $query->where('locale', 'tr')->where('slug', $record['slug']['tr']))
                ->first();

            if (! $existing) {
                $existing = $repository->create($this->recordFields($record, []));
                $new[$key] = $existing;
            }

            if ($model === Page::class) {
                $this->pageIds[$key] = $existing->id;
            }
        }

        foreach ($new as $key => $item) {
            $repository->update($item->id, $this->recordFields($records[$key], $records[$key]['blocks'] ?? []));
        }

        return count($new);
    }

    private function recordFields(array $record, array $blocks): array
    {
        $languages = $record['languages'] ?? array_keys($record['title']);

        return [
            ...array_diff_key($record, ['blocks' => 1, 'medias' => 1, 'languages' => 1]),
            'published' => $record['published'] ?? true,
            'languages' => array_map(fn (string $locale) => [
                'value' => $locale,
                'published' => in_array($locale, $languages, true),
            ], getLocales()),
            'medias' => $this->mediaFields($record['medias'] ?? []),
            'blocks' => array_map(fn (array $block) => $this->blockFields($block, 'a17-block-app-'), $blocks),
        ];
    }

    private function blockFields(array $block, string $prefix): array
    {
        return [
            'id' => ++$this->blockId,
            'type' => $prefix.$block['type'],
            'editor_name' => 'default',
            'content' => $block['content'] ?? [],
            'medias' => $this->mediaFields($block['medias'] ?? []),
            'browsers' => isset($block['page']) ? ['link_page' => [$this->pageReference($block['page'])]] : [],
            'blocks' => collect($block['repeaters'] ?? [])->map(fn (array $items, string $name) => array_map(
                fn (array $item) => $this->blockFields(['type' => $name] + $item, 'dynamic-repeater-'),
                $items,
            ))->all(),
        ];
    }

    private function pageReference(string $key): array
    {
        return [
            'id' => $this->pageIds[$key] ?? throw new RuntimeException("Örnek içerikte \"$key\" sayfası yok."),
            'endpointType' => 'pages',
        ];
    }

    private function loadMenus(array $menus): int
    {
        $filled = array_filter($this->settings->live('menuler'));

        if ($menus === [] || $filled !== []) {
            return 0;
        }

        $this->publish('menuler', array_map(fn (array $links) => array_map(fn (array $link) => [
            'page' => isset($link['page']) ? (string) $this->pageReference($link['page'])['id'] : null,
        ] + $link, $links), $menus));

        return count($menus);
    }

    private function loadRedirects(array $redirects): int
    {
        $count = 0;

        foreach ($redirects as $from => $to) {
            if (Redirect::withTrashed()->where('from_path', $from)->doesntExist()) {
                $this->redirects->create(['from_path' => $from, 'to_path' => $to, 'published' => true]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Bir role tek görsel veya görsel listesi verilebilir.
     *
     * @param array<string, array{file: string, alt?: array<string, string>, caption?: array<string, string>}> $medias rol => görsel */
    private function mediaFields(array $medias): array
    {
        return array_map(fn (array $images) => array_map(fn (array $image) => [
            'id' => ($media = $this->media($image))->id,
            'crops' => ['default' => ['name' => 'default', 'x' => 0, 'y' => 0, 'width' => $media->width, 'height' => $media->height]],
            'metadatas' => ['custom' => ['altText' => null, 'caption' => null, 'video' => null]],
        ], array_is_list($images) ? $images : [$images]), $medias);
    }

    private function media(array $image): TwillModelContract
    {
        // Aynı dosya kütüphaneye bir kez eklenir.
        $uuid = 'demo/'.$image['file'];

        if ($media = Media::query()->where('uuid', $uuid)->first()) {
            return $media;
        }

        $source = $this->images.'/'.$image['file'];
        [$width, $height] = getimagesize($source);
        Storage::disk(config('twill.media_library.disk'))->put($uuid, file_get_contents($source));

        return $this->medias->create([
            'uuid' => $uuid,
            'filename' => $image['file'],
            'width' => $width,
            'height' => $height,
            'alt_text' => $image['alt'] ?? null,
            'caption' => $image['caption'] ?? null,
        ]);
    }
}
