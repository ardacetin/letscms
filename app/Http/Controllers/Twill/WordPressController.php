<?php

namespace App\Http\Controllers\Twill;

use App\Enums\PageTemplate;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\WordPress\Files;
use App\WordPress\Importer;
use App\WordPress\ImportFailed;
use App\WordPress\Plan;
use App\WordPress\Reader;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** WordPress'ten aktarım: dosya, önizleme, adımlar ve rapor. Yalnızca kullanıcıları yönetebilen kişi açar. */
class WordPressController
{
    private const MENU_TYPES = ['nav_menu_item', 'wp_navigation'];

    public function __construct(private readonly Files $files, private readonly Plan $plan, private readonly Importer $importer) {}

    public function index(): View
    {
        $import = WordPressImport::current();

        if ($import?->isRunning()) {
            return view('panel.wordpress.progress', ['import' => $import, 'progress' => $this->progress($import)]);
        }

        if ($import !== null) {
            return view('panel.wordpress.plan', [
                'import' => $import, 'types' => $this->plan->types($import), 'targets' => $this->plan->targets(...), 'asPages' => $this->plan->asPages($import), 'others' => $this->plan->others($import), 'languages' => $this->plan->languages($import),
                'menus' => $this->plan->menus($import), 'pages' => $this->plan->pages($import), 'chosen' => $import->options ?? $this->plan->defaults($import),
                'taken' => ['anasayfa' => $this->plan->existing(PageTemplate::Home), 'haberler' => $this->plan->existing(PageTemplate::News)],
                'done' => $import->records()->where('status', WordPressRecord::DONE)->count(),
            ]);
        }

        $last = self::last();

        return view('panel.wordpress.index', [
            'exports' => $this->files->exports(), 'archives' => $this->files->archives(), 'uploadLimit' => (int) UploadedFile::getMaxFilesize(),
            'last' => $last,
            'menusLeft' => $last !== null && $this->menusLeft($last),
            'summary' => $last?->records()->selectRaw('type, status, count(*) as total')->groupBy('type', 'status')->get()->groupBy('type'),
            'notes' => $last?->records()->whereNotNull('note')->where('type', '!=', 'nav_menu_item')->orderByRaw("status = 'hata' desc")->orderBy('id')->paginate(50)->withQueryString(),
        ]);
    }

    /** Menüsü seçilip hiçbir bağlantısı gelmemiş aktarım. */
    private function menusLeft(WordPressImport $import): bool
    {
        return array_filter((array) $import->option('menuler')) !== []
            && $import->records()->whereIn('type', self::MENU_TYPES)->exists()
            && $import->records()->whereIn('type', self::MENU_TYPES)->where('status', WordPressRecord::DONE)->doesntExist();
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate(['dosya' => ['required', 'file', 'extensions:xml,zip']], attributes: ['dosya' => __('Dosya')]);
        $file = $request->file('dosya');
        $this->attempt(fn () => $this->files->add($file->getRealPath(), $file->getClientOriginalName()));

        return $this->back(__('Dosya eklendi. Site değişmedi.'));
    }

    public function forget(string $file): RedirectResponse
    {
        WordPressImport::current() === null || throw ValidationException::withMessages(['dosya' => __('Aktarım sürerken dosya silinemez.')])->redirectTo(route('twill.wordpress.index'));
        $this->files->delete($file);

        return $this->back(__('Dosya silindi.'));
    }

    public function read(Reader $reader): RedirectResponse
    {
        if (WordPressImport::current() === null) {
            $names = array_keys($this->files->exports());
            $this->attempt(fn () => $names === [] ? throw new ImportFailed(__('Önce WordPress\'ten indirdiğiniz XML dosyasını yükleyin.')) : $reader->start($names));
        }

        return redirect()->route('twill.wordpress.index');
    }

    public function start(Request $request): RedirectResponse
    {
        $import = WordPressImport::current();

        if ($import?->status === 'hazir') {
            $request->validate($this->plan->rules($import), attributes: ['anasayfa' => __('Ana sayfa'), 'haberler' => __('Haber listesi')]);
            $this->importer->begin($import, $this->plan->options($import, $request->all()));
        }

        return redirect()->route('twill.wordpress.index');
    }

    /** Aktarılmış sayfaların tasarımını eski siteden yeniden alır. */
    public function refresh(): RedirectResponse
    {
        $last = self::last();

        if (WordPressImport::current() === null && $last !== null) {
            $this->importer->refresh($last);
        }

        return redirect()->route('twill.wordpress.index');
    }

    private static function last(): ?WordPressImport
    {
        return WordPressImport::query()->where('status', 'bitti')->whereNotNull('options')->whereNotNull('finished_at')->latest('id')->first();
    }

    /** Betik bu adresi iş bitene kadar çağırır; betik çalışmıyorsa "Devam et" düğmesi aynı işi yapar. */
    public function step(Request $request): JsonResponse|RedirectResponse
    {
        $import = WordPressImport::current();
        $worked = true;

        try {
            $worked = ! $import?->isRunning() || $this->importer->step($import);
        } catch (ImportFailed $problem) {
            // Okunamayan dosyayla sürdürülecek bir şey yoktur.
            $import->forceFill(['status' => 'bitti'])->save();
            $back = redirect()->route('twill.wordpress.index')->withErrors(['dosya' => $problem->getMessage()]);

            return $request->expectsJson() ? response()->json(['bitti' => true, 'adres' => $back->getTargetUrl()]) : $back;
        }

        if (! $request->expectsJson()) {
            return redirect()->route('twill.wordpress.index');
        }

        return response()->json(['bitti' => ! $import?->isRunning(), 'mesgul' => ! $worked, 'adres' => route('twill.wordpress.index')] + ($import ? $this->progress($import) : []));
    }

    public function stop(): RedirectResponse
    {
        $import = WordPressImport::current();

        if ($import !== null && $this->files->alone(fn () => $this->importer->stop($import) ?? true) === null) {
            throw ValidationException::withMessages(['dosya' => __('Bir adım çalışıyor. Birkaç saniye sonra yeniden deneyin.')])->redirectTo(route('twill.wordpress.index'));
        }

        return $this->back(__('Aktarım bırakıldı. O ana kadar aktarılanlar sitede duruyor; geri almak için Yedekler ekranındaki "WordPress aktarımından önce" yedeğini geri yükleyin.'));
    }

    /** @return array{asama: string, sira: int, toplam: int, yuzde: int, ayrinti: string} */
    private function progress(WordPressImport $import): array
    {
        $names = Importer::phases($import);
        $phases = array_keys($names);
        $counts = $import->records()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $reading = $import->status === 'okunuyor';
        $index = (int) array_search($import->phase, $phases, true);
        $refreshing = $import->phase === 'yenile';
        $left = $refreshing ? $import->records()->where('status', WordPressRecord::DONE)->whereIn('target_type', ['pages', 'articles', 'entries'])->where('id', '>', $import->position)->count()
            : (int) $counts->only([WordPressRecord::WAITING, WordPressRecord::OPENED])->sum();

        return [
            'asama' => $reading ? __('Dosya okunuyor') : __($names[$import->phase] ?? 'Bitiyor'),
            'sira' => $reading ? 1 : $index + 1,
            'toplam' => $reading ? 1 : count($phases),
            'yuzde' => $reading || $counts->sum() === 0 ? 0 : min(99, (int) round(($counts->sum() - $left) / $counts->sum() * 100)),
            'ayrinti' => $reading ? __(':count kayıt okundu', ['count' => $counts->sum()]) : __(':count kayıt kaldı', ['count' => $left]),
        ];
    }

    private function attempt(Closure $work): void
    {
        try {
            $work();
        } catch (ImportFailed $problem) {
            throw ValidationException::withMessages(['dosya' => $problem->getMessage()])->redirectTo(route('twill.wordpress.index'));
        }
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('twill.wordpress.index')->with('durum', $message);
    }
}
