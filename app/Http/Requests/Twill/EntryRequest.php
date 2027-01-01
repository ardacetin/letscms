<?php

namespace App\Http\Requests\Twill;

use App\Entries\EntryForm;
use App\Entries\Types;
use App\Models\Entry;
use App\Models\Type;

class EntryRequest extends ContentRequest
{
    private ?Entry $entry = null;

    /** Türü form değil kayıt belirler; yeni kayıtta denetleyici açık olan türü yazar. */
    protected function prepareForValidation(): void
    {
        $id = $this->route('entry') ?? $this->route('id');

        if ($id !== null && $this->entry = Entry::withTrashed()->find((int) $id)) {
            $this->merge(['type_id' => $this->entry->type_id]);
        }
    }

    private function type(): Type
    {
        return app(Types::class)->find((int) $this->input('type_id')) ?? abort(404);
    }

    protected function ownRules(): array
    {
        return app(EntryForm::class)->rules($this->type(), (array) $this->entry?->data);
    }

    public function attributes(): array
    {
        return parent::attributes() + app(EntryForm::class)->attributes($this->type());
    }
}
