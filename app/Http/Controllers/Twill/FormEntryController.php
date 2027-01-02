<?php

namespace App\Http\Controllers\Twill;

use App\Enums\FormFieldType;
use App\Forms\Entries;
use App\Models\FormEntry;
use App\Settings\Publisher;
use App\Settings\Settings;
use App\Support\SiteTime;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Formlardan gelen yanıtlar: okuma, dosya indirme, CSV ve silme. Yanıt eklenemez ve değiştirilemez. */
class FormEntryController
{
    public function __construct(private readonly Entries $entries, private readonly Publisher $publisher) {}

    public function index(Request $request, Settings $settings): View
    {
        return view('panel.entries', [
            'entries' => $this->filtered($request)->orderByDesc('id')->paginate(25)->withQueryString(),
            // Adı değişen formun eski yanıtları da aynı satırda; son ad geçerlidir.
            'forms' => FormEntry::query()->selectRaw('form_id, max(id) as last')->groupBy('form_id')->pluck('last')
                ->pipe(fn ($ids) => FormEntry::query()->whereKey($ids)->orderBy('form_title')->pluck('form_title', 'form_id')),
            'form' => $request->integer('form'),
            'last' => (int) $this->filtered($request)->max('id'),
            'unread' => $request->boolean('yeni'),
            'options' => $settings->live('form-yanitlari'),
        ]);
    }

    public function show(FormEntry $entry): View
    {
        $entry->read_at === null && $entry->forceFill(['read_at' => now()])->save();

        return view('panel.entry', ['entry' => $entry, 'answers' => $entry->answers(), 'email' => $entry->first(FormFieldType::Email)]);
    }

    public function file(FormEntry $entry, int $index): Response
    {
        $content = $this->entries->read($entry, $index);

        // Dosyayı ziyaretçi yükledi; tarayıcı açmaya çalışmasın, yalnızca indirsin.
        return response($content, headers: ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff'])
            ->withHeaders(['Content-Disposition' => response()->streamDownload(fn () => null, $entry->files()[$index]['name'])->headers->get('Content-Disposition')]);
    }

    public function export(Request $request): StreamedResponse
    {
        $columns = [];

        foreach ($this->filtered($request)->lazyById(200) as $entry) {
            $columns += array_fill_keys(array_keys(self::columns($entry)), true);
        }

        $this->publisher->log('form-yanitlari', 'yanit-indir');

        return response()->streamDownload(function () use ($request, $columns) {
            $output = fopen('php://output', 'w');
            // Excel'in Türkçe harfleri tanıması için.
            fwrite($output, "\u{FEFF}");
            $line = fn (array $cells) => fputcsv($output, array_map(self::cell(...), $cells), ';', escape: '');
            $line([__('Tarih'), __('Form'), __('Dil'), ...array_map(fn (string $column) => explode("\0", $column)[0], array_keys($columns))]);

            foreach ($this->filtered($request)->lazyById(200) as $entry) {
                $answers = self::columns($entry);
                $line([SiteTime::local($entry->created_at)->format('Y-m-d H:i'), $entry->form_title, $entry->locale, ...array_map(fn (string $column) => $answers[$column] ?? '', array_keys($columns))]);
            }

            fclose($output);
        }, config('site.key').'-form-yanitlari-'.SiteTime::now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        // Liste açıldıktan sonra gelen yanıtı kimse görmedi; "hepsini sil" ona dokunmaz.
        $request->validate(
            ['son' => [$request->boolean('hepsi') ? 'required' : 'nullable', 'integer'], 'onay' => ['accepted'], 'yanit' => [$request->boolean('hepsi') ? 'nullable' : 'required', 'array'], 'yanit.*' => ['integer']],
            ['onay.accepted' => __('Silinen yanıtların geri gelmeyeceğini onaylayın.'), 'yanit.required' => __('Silinecek yanıtları seçin.')],
        );
        $count = $this->entries->delete($request->boolean('hepsi') ? $this->filtered($request)->where('id', '<=', $request->integer('son')) : FormEntry::query()->whereKey($request->input('yanit')));
        $this->publisher->log('form-yanitlari', 'yanit-sil', [__(':count yanıt', ['count' => $count])]);

        return redirect()->route('twill.yanitlar.index', array_filter($request->only(['form', 'yeni'])))->with('durum', __(':count yanıt silindi.', ['count' => $count]));
    }

    /** @return Builder<FormEntry> */
    private function filtered(Request $request): Builder
    {
        return FormEntry::query()
            ->when($request->integer('form'), fn (Builder $query, int $form) => $query->where('form_id', $form))
            ->when($request->boolean('yeni'), fn (Builder $query) => $query->whereNull('read_at'));
    }

    /** @return array<string, string> soru => yanıt; aynı adlı ikinci soru kendi sütununu alır */
    private static function columns(FormEntry $entry): array
    {
        $columns = [];

        foreach ($entry->answers() ?? [] as $answer) {
            for ($column = $answer['label'], $repeat = 1; isset($columns[$column]); $repeat++) {
                $column = $answer['label']."\0".$repeat;
            }

            $columns[$column] = $answer['value'];
        }

        return $columns;
    }

    /** Hücre, tablo programında formül olarak çalışmasın. Telefon ve sayı olduğu gibi kalır. */
    private static function cell(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $value) && ! preg_match('/^(\+[0-9 ()]+|-?\d+([.,]\d+)?)$/', $value) ? "'".$value : $value;
    }
}
