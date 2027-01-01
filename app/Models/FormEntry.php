<?php

namespace App\Models;

use App\Enums\FormFieldType;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Bir formun panelde saklanan yanıtı. İçeriği şifrelidir; IP adresi ve tarayıcı bilgisi tutulmaz. */
class FormEntry extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $hidden = ['payload'];

    protected $casts = ['payload' => 'encrypted:array', 'bytes' => 'integer', 'mailed' => 'boolean', 'read_at' => 'datetime'];

    /** @return ?list<array{type: string, label: string, value: string}> uygulama anahtarı değiştiyse null */
    public function answers(): ?array
    {
        return $this->content()['answers'] ?? null;
    }

    /** @return list<array{name: string, file: ?string}> "file" boşsa dosya yer kalmadığı için saklanmamıştır */
    public function files(): array
    {
        return $this->content()['files'] ?? [];
    }

    public function first(FormFieldType $type): string
    {
        return (string) (collect($this->answers())->firstWhere('type', $type->value)['value'] ?? '');
    }

    /** Listede yanıtı ayırt ettiren ad. */
    public function sender(): string
    {
        $named = $this->first(FormFieldType::Name) ?: $this->first(FormFieldType::Email);

        return Str::limit($named ?: (string) (collect($this->answers())->pluck('value')->first(filled(...)) ?? ''), 80);
    }

    private function content(): ?array
    {
        try {
            return $this->payload;
        } catch (DecryptException) {
            return null;
        }
    }
}
