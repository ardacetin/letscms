<?php

namespace App\WordPress;

use App\Backup\BackupFailed;
use App\Backup\Backups;
use App\Models\Entry;
use App\Models\Redirect;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Repositories\FormRepository;
use App\Repositories\RedirectRepository;
use App\Settings\Publisher;
use App\Settings\Settings;
use App\Support\ContentResolver;
use App\Support\RedirectResolver;
use App\Support\SitePath;
use App\Support\SiteUrls;
use App\Webhook\Outbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Aktarımı küçük adımlarla yürütür: her istek birkaç saniye çalışır ve kaldığı yeri yazar. Böylece
 * cron, kuyruk ve uzun istek gerekmez; pencere kapanırsa sonradan sürdürülür.
 */
class Importer
{
    public const PHASES = [
        'yedek' => 'Yedek alınıyor', 'ortam' => 'Görseller ve belgeler alınıyor', 'tur' => 'İçerik türleri hazırlanıyor', 'tasima' => 'Kayıtlar içerik türüne taşınıyor', 'kategori' => 'Kategoriler ekleniyor', 'form' => 'Formlar kuruluyor',
        'icerik' => 'Sayfalar ve haberler açılıyor', 'govde' => 'Metinler bloklara çevriliyor', 'menu' => 'Menüler hazırlanıyor',
        'kimlik' => 'Site adı taslağa yazılıyor', 'yonlendirme' => 'Eski adresler yönlendiriliyor',
    ];

    /** Aktarılmış sayfaların yalnızca tasarımını yenileyen kısa iş. */
    public const REFRESH = ['yedek' => 'Yedek alınıyor', 'yenile' => 'Sayfaların tasarımı eski siteden alınıyor'];

    private const SECONDS = 8;

    /** Arka arkaya bu kadar dosyada bağlantı kurulamazsa kalanlar denenmez. */
    private const UNREACHABLE = 8;

    private float $deadline = 0;

    public function __construct(
        private readonly Files $files,
        private readonly Reader $reader,
        private readonly MediaStore $store,
        private readonly ContentImporter $contents,
        private readonly TypeImporter $types,
        private readonly MenuImporter $menus,
        private readonly FormConverter $forms,
        private readonly Backups $backups,
        private readonly Publisher $publisher,
        private readonly Settings $settings,
        private readonly Outbox $outbox,
        private readonly SiteUrls $urls,
    ) {}

    public function begin(WordPressImport $import, array $options): void
    {
        $import->forceFill(['status' => 'calisiyor', 'phase' => 'yedek', 'position' => 0, 'options' => $options])->save();
        $this->publisher->log('wordpress', 'wordpress-basla', [$import->site]);
    }

    /** Bitmiş aktarımın sayfalarını eski sitedeki görünümüyle yeniden kurar; panelde düzenlenenlere dokunmaz. */
    public function refresh(WordPressImport $import): void
    {
        $info = $import->info;
        unset($info['sayac']['yenilenen'], $info['sayac']['yenilenmedi'], $info['ulasilamiyor']);
        $import->forceFill(['status' => 'calisiyor', 'phase' => 'yedek', 'position' => 0, 'info' => ['yenile' => true] + $info])->save();
        $this->publisher->log('wordpress', 'wordpress-yenile', [$import->site]);
    }

    /** @return array<string, string> işin adımları */
    public static function phases(WordPressImport $import): array
    {
        return ($import->info['yenile'] ?? false) ? self::REFRESH : self::PHASES;
    }

    /** @return bool başka bir pencere aynı işi sürdürüyorsa false */
    public function step(WordPressImport $import, int $seconds = self::SECONDS): bool
    {
        function_exists('set_time_limit') && @set_time_limit(120);
        $this->deadline = microtime(true) + $seconds;

        return (bool) $this->files->alone(function () use ($import) {
            $import->refresh();
            $this->outbox->quietly(function () use ($import) {
                do {
                    $import->status === 'okunuyor' ? $this->reader->step($import, $this->deadline) : ($import->isRunning() && $this->phase($import));
                } while ($import->isRunning() && microtime(true) < $this->deadline);
            });

            return true;
        });
    }

    /** O ana kadar aktarılanlar kalır. */
    public function stop(WordPressImport $import): void
    {
        $this->close($import);
        $this->publisher->log('wordpress', 'wordpress-birak', [$import->site]);
    }

    private function phase(WordPressImport $import): void
    {
        try {
            match ($import->phase) {
                'yedek' => $this->backup($import),
                'ortam' => $this->each($import, $import->records()->where('type', 'attachment')->where('status', WordPressRecord::WAITING), $this->media(...)),
                'tur' => $this->types($import),
                'tasima' => $this->each($import, $import->records()->where('status', WordPressRecord::DONE)->where('target_type', 'pages')->whereIn('type', $this->typed($import)), $this->contents->move(...)),
                'kategori' => $this->categories($import),
                'form' => $this->each($import, $import->records()->whereIn('type', FormConverter::TYPES)->where('status', WordPressRecord::WAITING), $this->form(...)),
                'icerik' => $this->each($import, $import->records()->whereNotIn('type', Plan::HANDLED)->where('status', WordPressRecord::WAITING), $this->contents->open(...)),
                'govde' => $this->each($import, $import->records()->where('status', WordPressRecord::OPENED), fn (WordPressImport $import, WordPressRecord $record) => $this->contents->fill($import, $record, $this->deadline)),
                'yenile' => $this->each($import, $import->records()->where('status', WordPressRecord::DONE)->whereIn('target_type', ['pages', 'articles', 'entries']), fn (WordPressImport $import, WordPressRecord $record) => $this->contents->refresh($import, $record, $this->deadline)),
                'menu' => $this->menus($import),
                'kimlik' => $this->identity($import),
                'yonlendirme' => $this->each($import, $import->records()->where('status', WordPressRecord::DONE)->whereIn('target_type', ['pages', 'articles', 'entries']), $this->redirects(...)),
                default => $this->finish($import),
            };
        } catch (Paused) {
            $this->attempts($import, null);
        }
    }

    private function next(WordPressImport $import): void
    {
        $phases = array_keys(self::phases($import));
        $import->forceFill(['phase' => $phases[array_search($import->phase, $phases, true) + 1] ?? 'bitti', 'position' => 0])->save();
    }

    /** Sıradaki kaydı işler; biri hata verirse aktarım durmaz, neden rapora yazılır. */
    private function each(WordPressImport $import, Builder $records, callable $work): void
    {
        $record = $records->where('id', '>', $import->position)->orderBy('id')->first();

        if ($record === null) {
            $this->next($import);

            return;
        }

        // Tasarımı yenilenemeyen kayıt sitede eski hâliyle durur; aktarılmış sayılır.
        $failed = $import->phase === 'yenile' ? WordPressRecord::DONE : WordPressRecord::FAILED;

        // Bellek veya süre aşımı süreci öldürür ve hata yakalanamaz; aynı kayıt üçüncü kez denenmez.
        if ($this->attempts($import, $record->id) > 2) {
            $record->finish($failed, __('Sunucunun bellek veya süre sınırı yetmedi.'));
        } else {
            try {
                $work($import, $record);
            } catch (Paused $pause) {
                throw $pause;
            } catch (ImportFailed $problem) {
                $record->finish($failed, $problem->getMessage());
            } catch (Throwable $problem) {
                // Günlüğe içerik yazılmaz; yalnızca hatanın yeri.
                logger()->error('WordPress kaydı aktarılamadı.', ['kayit' => $record->source, 'hata' => $problem::class, 'yer' => basename($problem->getFile()).':'.$problem->getLine()]);
                $record->refresh()->finish($failed, __('Beklenmeyen bir hata oluştu; ayrıntısı uygulama günlüğünde.'));
            }
        }

        $import->position = $record->id;
        $this->attempts($import, null);
    }

    private function attempts(WordPressImport $import, ?int $id): int
    {
        $count = $id !== null && ($import->info['deneme'][0] ?? null) === $id ? $import->info['deneme'][1] + 1 : 1;
        $import->info = ['deneme' => $id === null ? null : [$id, $count]] + $import->info;
        $import->save();

        return $count;
    }

    private function backup(WordPressImport $import): void
    {
        try {
            $name = $this->backups->create('aktarim', false);
        } catch (BackupFailed $problem) {
            $import->forceFill(['status' => ($import->info['yenile'] ?? false) ? 'bitti' : 'hazir', 'phase' => null, 'info' => ['sorun' => $problem->getMessage(), 'yenile' => false] + $import->info])->save();

            return;
        }

        $import->info = ['yedek' => $name, 'sorun' => null] + $import->info;
        $this->next($import);
    }

    private function media(WordPressImport $import, WordPressRecord $record): void
    {
        $info = $import->info;

        $data = $record->data;
        $locale = $this->contents->locale($import, $record) ?: config('site.default_locale');

        try {
            $record->done($this->store->store($record->link, [$locale => Str::limit(Export::plain($data['meta']['_wp_attachment_image_alt'] ?? ''), 300, '')], [$locale => Str::limit(Export::plain($data['excerpt']), 300, '')], ! ($info['ulasilamiyor'] ?? false)));
            $info['ard_arda'] = 0;
        } catch (Unreachable $problem) {
            $record->finish(WordPressRecord::FAILED, $problem->getMessage());
            $info['ard_arda'] = ($info['ard_arda'] ?? 0) + 1;
            $info['ulasilamiyor'] = $info['ard_arda'] >= self::UNREACHABLE;
        }

        $import->info = $info;
    }

    /** @return list<string> içerik türüne giden eski türler */
    private function typed(WordPressImport $import): array
    {
        return array_map(strval(...), array_keys(array_filter($import->option('turler'), fn (string $target) => TypeImporter::typeId($target) !== null)));
    }

    /** Her adımda bir tür; yeni tür açılınca seçim onun numarasına döner, kesinti ikinci kez açmaz. */
    private function types(WordPressImport $import): void
    {
        $left = array_diff_key(array_filter($import->option('turler'), fn (string $target) => $target === TypeImporter::NEW || TypeImporter::typeId($target) !== null), $import->info['tur_kategorileri'] ?? []);

        if ($left === []) {
            $this->next($import);

            return;
        }

        $source = (string) array_key_first($left);
        DB::transaction(function () use ($import, $source, $left) {
            $this->types->prepare($import, $source, $left[$source], fn (WordPressRecord $record) => $this->contents->locale($import, $record));
            $import->save();
        });
    }

    /** En çok kullanılan kategoriler sitenin haber kategorilerine eklenir. */
    private function categories(WordPressImport $import): void
    {
        $types = array_keys(array_filter($import->option('turler'), fn (string $target) => in_array($target, ['news', 'announcement'], true)));
        $used = $names = [];

        foreach ($import->records()->whereIn('type', $types)->where('status', WordPressRecord::WAITING)->lazyById(200) as $record) {
            $locale = $this->contents->locale($import, $record);

            foreach ($locale === '' ? [] : ContentImporter::categories($record->data) as $slug => $name) {
                $used[$slug] = ($used[$slug] ?? 0) + ($slug === ContentImporter::category($record->data) ? 1000 : 1);
                $names[$slug][$locale] ??= Str::limit($name, 60, '');
            }
        }

        // Yalnızca başka dildeki yazılarda geçen kategori sitenin dilinde adsız kalmasın.
        $names = array_map(fn (array $name) => $name + [config('site.default_locale') => reset($name)], $names);
        $draft = $this->settings->draft('icerik');
        $content = $draft ?? $this->settings->live('icerik');
        $known = array_column($content['categories'], 'slug');
        arsort($used);
        $new = array_values(array_diff(array_keys($used), $known));

        if ($new !== []) {
            $content['categories'] = [...$content['categories'], ...array_map(fn (string $slug) => ['slug' => $slug, 'name' => $names[$slug]], $new)];
            $this->publisher->saveDraft('icerik', $content);
            // Yöneticinin yarım kalmış taslağı onun adına yayımlanmaz.
            if ($draft === null) {
                $this->publisher->publish(['icerik'], 'WordPress aktarımı');
            } else {
                $import->info = ['kategori_taslakta' => true] + $import->info;
            }

            $import->count('kategori', count($new));
        }

        $import->info = ['kategoriler' => [...$known, ...$new]] + $import->info;
        $this->next($import);
    }

    private function form(WordPressImport $import, WordPressRecord $record): void
    {
        $locale = $this->contents->locale($import, $record);
        $fields = $locale === '' ? [] : $this->forms->convert($record->type, $record->data, $locale, (string) $this->settings->live('genel')['email']);

        if ($fields === []) {
            $record->finish(WordPressRecord::SKIPPED, $locale === '' ? __('Bu dil aktarılmıyor.') : __('Formda aktarılabilecek soru bulunamadı.'));

            return;
        }

        DB::transaction(fn () => $record->done(app(FormRepository::class)->create($fields + ['published' => true]), __('Alıcıları ve teşekkür metnini Formlar bölümünde denetleyin.')));
    }

    private function menus(WordPressImport $import): void
    {
        $this->menus->run($import);
        $this->next($import);
    }

    private function identity(WordPressImport $import): void
    {
        if ($import->option('kimlik') && $import->info['title'] !== '') {
            $content = $this->settings->draft('genel') ?? $this->settings->live('genel');
            $locale = ($import->option('diller')[Plan::defaultLanguage($import)] ?? '') ?: config('site.default_locale');
            $content['name'] = Str::limit($import->info['title'], 120, '');

            if ($import->info['tagline'] !== '') {
                $content['tagline'] = [$locale => Str::limit($import->info['tagline'], 120, '')] + (array) $content['tagline'];
            }

            $this->publisher->saveDraft('genel', $content);
            $import->info = ['kimlik_taslakta' => true] + $import->info;
        }

        $this->next($import);
    }

    private function redirects(WordPressImport $import, WordPressRecord $record): void
    {
        $locale = $this->contents->locale($import, $record);
        $target = $record->target();
        $to = $target === null || $locale === '' ? null : $this->urls->for($target, $locale);
        $old = (string) parse_url((string) $record->link, PHP_URL_PATH);

        if ($to !== null && trim($old, '/') !== '' && parse_url((string) $record->link, PHP_URL_QUERY) === null) {
            $this->redirect($import, $old, $to);

            foreach ($record->data['old_slugs'] as $slug) {
                $this->redirect($import, rtrim(dirname(rtrim($old, '/')), '/').'/'.$slug, $to);
            }
        }

        $base = (string) parse_url($import->site, PHP_URL_PATH).Address::language((string) $record->link, $import->site, $record->locale ?? '-');

        foreach ($record->target_type === 'articles' && $locale !== '' ? $record->data['terms'] : [] as [$taxonomy, $slug]) {
            $prefix = ['category' => 'category', 'post_tag' => 'tag'][$taxonomy] ?? null;
            $prefix === null || $this->redirect($import, "$base/$prefix/$slug", $this->urls->newsIndex($locale));
        }

        $list = $target instanceof Entry && $target->type !== null && $locale !== '' ? $this->urls->type($target->type, $locale) : null;

        // Türün liste sayfası yoksa aynı adresteki sayfa listenin yerini tutar.
        if ($list === null && $target instanceof Entry && $to !== null && app(ContentResolver::class)->resolve(dirname($to)) !== null) {
            $list = dirname($to);
        }

        foreach ($list === null ? [] : $record->data['terms'] as [$taxonomy, $slug]) {
            TypeImporter::isCategory($taxonomy) && $this->redirect($import, "$base/$taxonomy/$slug", $list);
        }
    }

    public function redirect(WordPressImport $import, string $from, string $to): void
    {
        $from = SitePath::normalize($from);

        if ($from === null || $from === '/' || mb_strlen($from) > 500 || mb_strtolower($from) === mb_strtolower($to) || SitePath::isReserved($from)
            || Redirect::query()->where('from_path', $from)->exists() || app(ContentResolver::class)->resolve($from) !== null || app(RedirectResolver::class)->wouldLoop($from, $to)) {
            return;
        }

        app(RedirectRepository::class)->create(['from_path' => $from, 'to_path' => $to, 'published' => true]);
        $import->count('yonlendirme');
    }

    private function finish(WordPressImport $import): void
    {
        if ($import->info['yenile'] ?? false) {
            $this->close($import);
            $this->publisher->log('wordpress', 'wordpress-bitti', [$import->site]);

            return;
        }

        $tags = $import->records()->whereNotNull('data')->lazyById(200)->flatMap(fn (WordPressRecord $record) => array_column(array_filter($record->data['terms'] ?? [], fn (array $term) => $term[0] === 'post_tag'), 1));
        $import->info = ['etiket' => $tags->unique()->count()] + $import->info;
        $this->close($import);
        $this->publisher->log('wordpress', 'wordpress-bitti', [$import->site]);
    }

    /** Eski sitenin dosyası ve ham içeriği sunucuda bırakılmaz. */
    private function close(WordPressImport $import): void
    {
        $import->records()->whereNotNull('data')->update(['data' => null]);
        // Panelde sonradan düzenlenen sayfa, ilk aktarımın bitişinden sonraki kaydıyla tanınır.
        $import->forceFill(['status' => 'bitti', 'phase' => null, 'finished_at' => ($import->info['yenile'] ?? false) ? $import->finished_at : now(), 'info' => ['yenile' => false] + $import->info])->save();
        $this->files->clear();
    }
}
