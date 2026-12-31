<?php

namespace App\Settings;

use App\Repositories\FormRepository;
use App\Site\Site;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Yayında içeriği olmayan ayar bölümlerini bir kez doldurur. Migration'lardan
 * sonra çalışır: ilk kurulumda site.json varsayılanlarını, eski sürümden gelen
 * kurulumda eski tablolardaki değerleri aktarır. Var olan bölüme dokunmaz.
 */
class Installer
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly Settings $settings,
        private readonly Publisher $publisher,
        private readonly Runtime $runtime,
        private readonly Site $site,
    ) {}

    /** @return list<string> doldurulan bölümler */
    public function run(): array
    {
        if (! $this->site->isValid() || ! Schema::hasTable('setting_sections') || ! Schema::hasTable('forms')) {
            return [];
        }

        $this->settings->reload();
        $legacy = $this->legacy();
        $installed = [];

        foreach ($this->registry->all() as $key => $section) {
            if ($this->settings->version($key) > 0) {
                continue;
            }

            $this->publisher->install($key, ($legacy[$key] ?? []) + $section->defaults(), isset($legacy[$key]) ? 'Eski sürümden aktarıldı' : 'İlk kurulum');
            $installed[] = $key;
        }

        $this->runtime->refresh();

        if (DB::table('forms')->doesntExist()) {
            app(FormRepository::class)->createContactForm((string) config('site.contact.recipient'));
        }

        return $installed;
    }

    /** @return array<string, array<string, mixed>> */
    private function legacy(): array
    {
        $row = Schema::hasTable('site_settings') ? (array) DB::table('site_settings')->first() : [];
        $menus = Schema::hasTable('menus') ? DB::table('menus')->whereNotNull('items')->pluck('items', 'key')->all() : [];

        if ($row === [] && $menus === []) {
            return [];
        }

        $legacy = [];

        if ($row !== []) {
            $medias = $this->medias((int) $row['id']);
            $fields = array_intersect_key($row, $this->registry->find('genel')->fields());
            $legacy['genel'] = array_filter($fields + json_decode($row['texts'] ?? '[]', true) + $medias, fn (mixed $value) => $value !== null);
            $legacy['seo'] = array_intersect_key($medias, ['share' => 1]);
        }

        foreach ($menus as $place => $items) {
            $legacy['menuler'][$place] = array_map(fn (array $item) => [
                'page' => isset($item['browsers']['page'][0]['id']) ? (string) $item['browsers']['page'][0]['id'] : null,
            ] + $item, json_decode($items, true));
        }

        foreach ($legacy as $key => $content) {
            $fields = $this->registry->find($key)->fields();
            $legacy[$key] = collect($content)->intersectByKeys($fields)
                ->map(fn (mixed $value, string $name) => $fields[$name]->normalize($value))->all();
        }

        return $legacy;
    }

    /** @return array<string, list<array>> rol => görseller */
    private function medias(int $id): array
    {
        return DB::table(config('twill.mediables_table', 'twill_mediables'))
            ->where(['mediable_type' => 'siteSettings', 'mediable_id' => $id])->whereNull('deleted_at')->orderBy('id')->get()
            ->unique('role')
            ->mapWithKeys(fn (object $media) => [$media->role => [[
                'id' => $media->media_id,
                'crops' => ['default' => ['x' => $media->crop_x, 'y' => $media->crop_y, 'width' => $media->crop_w, 'height' => $media->crop_h]],
                'metadatas' => ['custom' => json_decode($media->metadatas ?: '[]', true)],
            ]]])->all();
    }
}
