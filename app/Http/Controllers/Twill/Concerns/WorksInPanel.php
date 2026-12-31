<?php

namespace App\Http\Controllers\Twill\Concerns;

use A17\Twill\Models\Contracts\TwillModelContract;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Panel\EditGuard;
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

    protected function form(?int $id, ?TwillModelContract $item = null): array
    {
        $form = parent::form($id, $item);

        if ($id) {
            $form['saveUrl'] = EditGuard::sign($this->moduleName.':'.$id, $form['saveUrl']);
        }

        if (! $this->mayPublish()) {
            $draft = [['name' => 'draft-revision', 'text' => 'Taslak sürüm olarak kaydet']];
            $live = (bool) $form['item']?->published;

            $form['publish'] = false;
            $form['submitOptions'] = array_fill_keys(['draft', 'live', 'update'], $live ? $draft : [
                ['name' => 'save', 'text' => 'Taslağı kaydet'], ['name' => 'save-close', 'text' => 'Kaydet ve kapat'],
            ]);
        }

        View::share('form', $form);

        return $form;
    }

    public function update(int|TwillModelContract $id, ?int $submoduleId = null): JsonResponse
    {
        $itemId = $id instanceof TwillModelContract ? $id->getKey() : request()->route(Str::singular($this->moduleName), $id);
        $record = $this->moduleName.':'.(int) $itemId;

        if ($conflict = EditGuard::conflict($record)) {
            return $this->respondWithError($conflict);
        }

        $response = parent::update($id, $submoduleId);
        // Kayıt model olayında işaretlenir; taslak sürüm modeli kaydetmediği için burada.
        EditGuard::touch($record);

        return $response;
    }

    protected function mayPublish(): bool
    {
        return Auth::guard('twill_users')->user()?->can('panel', [$this->panelArea(), PanelAction::Publish]) ?? false;
    }
}
