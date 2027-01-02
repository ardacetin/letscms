<?php

namespace App\Http\Controllers\Twill\Concerns;

use A17\Twill\Models\Contracts\TwillModelContract;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Panel\EditGuard;
use App\Support\SiteTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Bütün modül formlarında ortak: eşzamanlı düzenleme denetimi ve yayımlama yetkisi
 * olmayan kullanıcıya yalnızca taslak seçeneklerinin gösterilmesi. Yetkinin kendisi
 * AuthorizePanel içinde denetlenir.
 */
trait WorksInPanel
{
    abstract protected function panelArea(): PanelArea;

    /** Twill denetleyiciyi, kullanıcının dili bilinmeden kurar; ekran adları istek başlarken çevrilir. */
    public function callAction($method, $parameters)
    {
        $this->titleColumnLabel = __($this->titleColumnLabel);
        $this->modelTitle = __($this->modelTitle);
        // Tekrarlanan alanların adları da denetleyiciyle birlikte kurulmuştur.
        $this->getForm($this->repository->getBaseModel())->registerDynamicRepeaters();

        return parent::callAction($method, $parameters);
    }

    protected function form(?int $id, ?TwillModelContract $item = null): array
    {
        $form = parent::form($id, $item);

        if ($id) {
            $form['saveUrl'] = EditGuard::sign($this->moduleName.':'.$id, $form['saveUrl']);
        }

        if (! $this->mayPublish()) {
            $draft = [['name' => 'draft-revision', 'text' => __('Taslak sürüm olarak kaydet')]];
            $live = (bool) $form['item']?->published;

            $form['publish'] = false;
            $form['submitOptions'] = array_fill_keys(['draft', 'live', 'update'], $live ? $draft : [
                ['name' => 'save', 'text' => __('Taslağı kaydet')], ['name' => 'save-close', 'text' => __('Kaydet ve kapat')],
            ]);
        } elseif ($form['submitOptions'] !== null && ! ($form['item']?->cmsRestoring ?? false)) {
            $form['submitOptions'] = $this->publishFirst($form['submitOptions']);
        }

        View::share('form', $form);

        return $form;
    }

    /**
     * En sık yapılan iş ilk düğmede durur: taslakta da yayındaki kayıtta da "Kaydet ve yayınla".
     *
     * @param  array<string, list<array{name: string, text: string}>>  $options
     */
    private function publishFirst(array $options): array
    {
        return collect($options)->map(fn (array $list, string $state) => [
            ['name' => $state === 'draft' ? 'yayinla' : ($state === 'live' ? 'publish' : 'update'), 'text' => __('Kaydet ve yayınla')],
            ...array_filter($list, fn (array $option) => ! in_array($option['name'], ['publish', 'update'], true)),
        ])->all();
    }

    public function update(int|TwillModelContract $id, ?int $submoduleId = null): JsonResponse
    {
        $itemId = $id instanceof TwillModelContract ? $id->getKey() : request()->route(Str::singular($this->moduleName), $id);
        $record = $this->moduleName.':'.(int) $itemId;
        // Taslakta "Kaydet ve yayınla": durum anahtarını ayrıca açmak gerekmez.
        $publish = request()->input('cmsSaveType') === 'yayinla';

        if ($publish) {
            request()->merge(['published' => true]);
        }

        return EditGuard::exclusive($record, function () use ($id, $itemId, $submoduleId, $record, $publish) {
            if ($conflict = EditGuard::conflict($record)) {
                return $this->respondWithError($conflict);
            }

            $response = parent::update($id, $submoduleId);
            // Kayıt model olayında işaretlenir; taslak sürüm modeli kaydetmediği için burada.
            EditGuard::touch($record);

            if ($publish) {
                $starts = $this->repository->getById($itemId)->publish_start_date ?? null;
                session()->flash('status', $starts?->isFuture()
                    ? __('Kaydedildi. Sitede :date tarihinde görünecek.', ['date' => SiteTime::local($starts)->translatedFormat('j F Y H:i')])
                    : __('Kaydedildi ve yayımlandı.'));

                // Form yeniden açılır; durum anahtarı ve düğmeler yayındaki kayda göre gelir.
                return response()->json(['redirect' => request()->url().'/edit']);
            }

            return $response;
        });
    }

    protected function mayPublish(): bool
    {
        return Auth::guard('twill_users')->user()?->can('panel', [$this->panelArea(), PanelAction::Publish]) ?? false;
    }
}
