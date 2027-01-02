<?php

namespace App\Http\Controllers\Twill;

use App\Enums\PanelAction;
use App\Models\SettingLog;
use App\Models\SettingVersion;
use App\Panel\EditGuard;
use App\Repositories\SettingSectionRepository;
use App\Settings\Field;
use App\Settings\Publisher;
use App\Settings\Secrets;
use App\Settings\Section;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Validation\ValidationException;

/** Bütün ayar bölümlerinin ortak formu, yayın ekranı, sürümleri ve geri alması. */
class SettingsController
{
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly Settings $settings,
        private readonly Publisher $publisher,
        private readonly SettingSectionRepository $repository,
    ) {}

    public function edit(string $section): View
    {
        $current = $this->sections->find($section);
        $content = $this->settings->draft($section) ?? $this->settings->live($section);
        $form = $current->form();
        $form->registerDynamicRepeaters();

        // Formun ilk açılışında bağlı alanların doğru görünmesi için bütün alanlar değer taşır.
        $data = [
            'section' => $current,
            'item' => $this->repository->withMedias($current, $content),
            'form_fields' => $this->repository->formFields($current, $content),
            'moduleName' => 'settingSections',
            'saveUrl' => EditGuard::sign("ayar:$section", route('twill.ayar.update', $section, false)),
            'editableTitle' => false,
            'customTitle' => $current->title(),
            'publish' => false,
            'schedule' => false,
            'translate' => $this->hasTranslations($current->fields()),
            'controlLanguagesPublication' => false,
            'submitOptions' => $this->submitOptions($section),
            'hasDraft' => $this->settings->draft($section) !== null,
            'version' => $this->settings->version($section),
            'notices' => $this->publisher->notices([$section]),
            'secrets' => $this->secrets($current, $content),
            'canPublish' => $this->allowed($section, PanelAction::Publish),
        ];

        ViewFactory::share('form', $data);

        return view('panel.section', $data + ['formBuilder' => $form->toFrontend()]);
    }

    public function update(Request $request, string $section): JsonResponse
    {
        return $this->exclusive([$section], fn () => $this->saveForm($request, $section));
    }

    private function saveForm(Request $request, string $section): JsonResponse
    {
        if ($conflict = EditGuard::conflict("ayar:$section")) {
            return response()->json(['message' => $conflict, 'variant' => 'error']);
        }

        $current = $this->sections->find($section);

        $previous = $this->settings->draft($section) ?? $this->settings->live($section);

        try {
            $content = $current->validated($request->all(), $previous);
        } catch (ValidationException $exception) {
            // Twill formu hataları alan adına göre düz bir listede bekler.
            return response()->json(collect($exception->errors())->mapWithKeys(fn (array $messages, string $name) => [
                str_starts_with($name, 'repeaters.') ? $name : Field::input($name) => $messages,
            ]), 422);
        }

        foreach ($current->fields() as $name => $field) {
            if ($field->type === 'secret') {
                $value = $request->input(Field::input($name));
                // Form yenilenmeden yeniden kaydedilirse aynı parola yeni bir değişiklik sayılmaz.
                $content[$name] = filled($value) && (string) $value !== Secrets::reveal($previous[$name]) ? Secrets::store($section, $name, (string) $value) : $previous[$name];
            }
        }

        $this->publisher->saveDraft($section, $content);
        EditGuard::touch("ayar:$section");

        if ($request->input('cmsSaveType') === 'yayinla') {
            return $this->publishForm($section);
        }

        if ($this->settings->draft($section) === null) {
            return response()->json(['message' => __('Kaydedildi. Yayındaki ayarlarla aynı, yayımlanacak bir değişiklik yok.'), 'variant' => 'success']);
        }

        $count = count($this->publisher->problems([$section]));

        return response()->json([
            'message' => $count > 0
                ? __('Taslak kaydedildi, site değişmedi. Yayımlamadan önce düzeltilecek :count nokta var; Yayın ekranında listeleniyor.', ['count' => $count])
                : __('Taslak kaydedildi, site değişmedi.'),
            'variant' => $count > 0 ? 'warning' : 'success',
        ]);
    }

    /** "Kaydet ve yayınla" fark ekranı açmadan yayımlar. Yalnızca engel veya geri alınamayan bir silme varsa durur. */
    private function publishForm(string $section): JsonResponse
    {
        if ($this->settings->draft($section) === null) {
            return response()->json(['message' => __('Kaydedildi. Yayındaki ayarlarla aynı, yayımlanacak bir değişiklik yok.'), 'variant' => 'success']);
        }

        $stop = match (true) {
            $this->publisher->problems([$section]) !== [] => __('Taslak kaydedildi ama yayımlanmadı. Aşağıdaki noktaları düzeltin.'),
            $this->sections->find($section)->destroysData($this->settings->draft($section)) => __('Taslak kaydedildi, henüz yayımlanmadı. Aşağıdaki uyarıyı okuyup yayımlayın.'),
            default => null,
        };

        if ($stop !== null) {
            session()->flash('durum', $stop);

            return response()->json(['redirect' => route('twill.ayar.yayin', $section)]);
        }

        $notices = $this->publisher->newNotices($section);
        $this->publisher->publish([$section]);

        if ($next = $this->sections->find($section)->nextScreen()) {
            session()->flash('durum', implode(' ', [__('Yayımlandı.'), ...$notices]));

            return response()->json(['redirect' => $next]);
        }

        return response()->json([
            'message' => implode(' ', [__('Yayımlandı. Site yeni ayarlarla açılıyor.'), ...$notices]),
            'variant' => $notices === [] ? 'success' : 'warning',
        ]);
    }

    public function review(string $section): View
    {
        $current = $this->sections->find($section);
        $together = array_values(array_filter(
            (array) request('birlikte'),
            fn (mixed $key) => is_string($key) && $key !== $section && in_array($key, $this->settings->drafts(), true) && $this->allowed($key, PanelAction::Publish),
        ));
        $keys = [$section, ...$together];

        return view('panel.publish', [
            'section' => $current,
            'changes' => $this->publisher->pending($section),
            'together' => $together,
            'others' => collect($this->settings->drafts())->reject(fn (string $key) => $key === $section || ! $this->allowed($key, PanelAction::Publish))
                ->mapWithKeys(fn (string $key) => [$key => $this->sections->find($key)->title()])->all(),
            'problems' => $this->settings->draft($section) === null ? [] : $this->publisher->problems($keys),
            'notices' => $this->settings->draft($section) === null ? [] : $this->publisher->notices($keys),
            'versions' => SettingVersion::query()->where('section', $section)->orderByDesc('number')->paginate(15),
            'version' => $this->settings->version($section),
            // Birlikte yayımlanacak taslaklar, yönetici bu ekrana baktıktan sonra değişmiş olmasın.
            'seen' => collect($together)->mapWithKeys(fn (string $key) => [$key => EditGuard::version("ayar:$key")])->all(),
            'log' => SettingLog::query()->where('section', $section)->latest('id')->limit(12)->get(),
            'can' => collect(PanelAction::cases())->mapWithKeys(fn (PanelAction $action) => [$action->value => $this->allowed($section, $action)])->all(),
            'token' => EditGuard::sign("ayar:$section", ''),
        ]);
    }

    public function publish(Request $request, string $section): RedirectResponse
    {
        $data = $request->validate(['not' => ['nullable', 'string', 'max:200'], 'birlikte' => ['array'], 'birlikte.*' => ['string'], 'surumler' => ['array'], 'surumler.*' => ['integer']]);
        $keys = array_values(array_unique([$section, ...array_filter($data['birlikte'] ?? [], fn (string $key) => $this->allowed($key, PanelAction::Publish))]));

        return $this->exclusive($keys, function () use ($section, $keys, $data) {
            $changed = collect($data['surumler'] ?? [])->only($keys)->first(fn (mixed $version, string $key) => (int) $version !== EditGuard::version("ayar:$key"));

            if ($conflict = EditGuard::conflict("ayar:$section") ?? ($changed === null ? null : __('Birlikte yayımlanacak bölümlerden biri siz bu ekrana baktıktan sonra değişti. Değişiklikleri yeniden inceleyin.'))) {
                return $this->back($section)->withErrors(['yayin' => $conflict]);
            }

            try {
                $this->publisher->publish($keys, $data['not'] ?? null);
            } catch (ValidationException $exception) {
                return redirect()->route('twill.ayar.yayin', [$section, 'birlikte' => array_slice($keys, 1)])->withErrors($exception->errors());
            }

            foreach ($keys as $key) {
                EditGuard::touch("ayar:$key");
            }

            return $this->back($section)->with('durum', __('Yayımlandı. Site yeni ayarlarla açılıyor.'));
        });
    }

    public function discard(string $section): RedirectResponse
    {
        return $this->changeDraft($section, function () use ($section) {
            $this->publisher->discardDraft($section);

            return __('Taslak silindi. Yayındaki ayarlar değişmedi.');
        });
    }

    public function defaults(string $section): RedirectResponse
    {
        return $this->changeDraft($section, function () use ($section) {
            $this->publisher->restoreDefaults($section);

            return $this->settings->draft($section) === null
                ? __('Yayındaki ayarlar zaten varsayılanlarla aynı.')
                : __('Varsayılanlar taslağa alındı. Site, yayımlayana kadar değişmez.');
        });
    }

    /** Sorunun önerdiği çözümü ilgili bölümlerin taslaklarına yazar. */
    public function fix(Request $request, string $section, int $index): RedirectResponse
    {
        $keys = [$section, ...array_filter((array) $request->input('birlikte'), 'is_string')];

        return $this->exclusive($keys, fn () => $this->applyFix($section, $keys, $index));
    }

    /** @param list<string> $keys */
    private function applyFix(string $section, array $keys, int $index): RedirectResponse
    {
        if ($conflict = EditGuard::conflict("ayar:$section")) {
            return $this->back($section)->withErrors(['yayin' => $conflict]);
        }

        $fix = $this->publisher->problems($keys)[$index]->fix ?? [];
        abort_if($fix === [], 404);

        foreach ($fix as $key => $values) {
            abort_unless($this->allowed($key, PanelAction::Edit), 403);
            $this->publisher->saveDraft($key, $values + ($this->settings->draft($key) ?? $this->settings->live($key)));
            EditGuard::touch("ayar:$key");
        }

        return redirect()->route('twill.ayar.yayin', [$section, 'birlikte' => array_values(array_unique([...array_slice($keys, 1), ...array_diff(array_keys($fix), [$section])]))])
            ->with('durum', __('Öneri taslağa eklendi.'));
    }

    public function version(string $section, int $number): View
    {
        $version = SettingVersion::query()->where(['section' => $section, 'number' => $number])->firstOrFail();
        $current = $this->sections->find($section);

        return view('panel.version', [
            'section' => $current,
            'version' => $version,
            'live' => $this->settings->version($section),
            'changes' => $current->changes($this->settings->live($section), $current->complete($version->content)),
            'can' => $this->allowed($section, PanelAction::Restore),
            'token' => EditGuard::sign("ayar:$section", ''),
        ]);
    }

    public function restore(string $section, int $number): RedirectResponse
    {
        return $this->changeDraft($section, function () use ($section, $number) {
            $this->publisher->restoreVersion($section, $number);

            return __(':number. sürüm taslağa alındı. Siteye yansıması için yayımlayın.', ['number' => $number]);
        });
    }

    public function forgetSecret(string $section, string $field): RedirectResponse
    {
        abort_unless(($this->sections->find($section)->fields()[$field] ?? null)?->type === 'secret', 404);

        Secrets::forget($section, $field);
        $this->publisher->log($section, 'gizli-deger', [__(':field silindi', ['field' => $this->sections->find($section)->fields()[$field]->label])]);

        return redirect()->route('twill.ayar.edit', $section)->with('durum', __('Kayıtlı değer silindi.'));
    }

    /** @param Closure(): string $change taslağı değiştirir ve durum iletisini döndürür */
    private function changeDraft(string $section, Closure $change): RedirectResponse
    {
        return $this->exclusive([$section], function () use ($section, $change) {
            if ($conflict = EditGuard::conflict("ayar:$section")) {
                return $this->back($section)->withErrors(['yayin' => $conflict]);
            }

            $message = $change();
            EditGuard::touch("ayar:$section");

            return $this->back($section)->with('durum', $message);
        });
    }

    /**
     * Ayarlar istek başında okunur; kilit alınınca güncel hâli yeniden okunur.
     *
     * @template T
     *
     * @param  list<string>  $sections
     * @param  Closure(): T  $work
     * @return T
     */
    private function exclusive(array $sections, Closure $work): mixed
    {
        return EditGuard::exclusive(array_map(fn (string $key) => "ayar:$key", $sections), function () use ($work) {
            $this->settings->reload();

            return $work();
        });
    }

    private function back(string $section): RedirectResponse
    {
        return redirect()->route('twill.ayar.yayin', $section);
    }

    private function allowed(string $section, PanelAction $action): bool
    {
        return auth('twill_users')->user()->can('panel', [$this->sections->find($section)->area(), $action]);
    }

    private function submitOptions(string $section): array
    {
        $options = [
            ...($this->allowed($section, PanelAction::Publish) ? [['name' => 'yayinla', 'text' => __('Kaydet ve yayınla')]] : []),
            ['name' => 'taslak', 'text' => __('Taslak olarak kaydet')],
        ];

        return ['draft' => $options, 'live' => $options, 'update' => $options];
    }

    /** @param array<string, Field> $fields */
    private function hasTranslations(array $fields): bool
    {
        return collect($fields)->contains(fn (Field $field) => $field->translatable || $this->hasTranslations($field->fields));
    }

    /** @return array<string, array{label: string, mask: string}> kayıtlı gizli değerler */
    private function secrets(Section $section, array $content): array
    {
        return collect($section->fields())->where('type', 'secret')->filter(fn (Field $field) => Secrets::exists($content[$field->name]))
            ->map(fn (Field $field) => ['label' => $field->label, 'mask' => Secrets::mask($content[$field->name])])->all();
    }
}
