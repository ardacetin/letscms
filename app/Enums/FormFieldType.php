<?php

namespace App\Enums;

enum FormFieldType: string
{
    case Name = 'ad';
    case Text = 'metin';
    case Email = 'eposta';
    case Phone = 'telefon';
    case Message = 'uzun-metin';
    case Select = 'liste';
    case Checkbox = 'onay';

    public function label(): string
    {
        return match ($this) {
            self::Name => 'Ad soyad',
            self::Text => 'Tek satır metin',
            self::Email => 'E-posta',
            self::Phone => 'Telefon',
            self::Message => 'Uzun metin',
            self::Select => 'Açılır liste',
            self::Checkbox => 'Onay kutusu',
        };
    }

    public function inputType(): string
    {
        return match ($this) {
            self::Email => 'email',
            self::Phone => 'tel',
            default => 'text',
        };
    }

    public function autocomplete(): ?string
    {
        return match ($this) {
            self::Name => 'name',
            self::Email => 'email',
            self::Phone => 'tel',
            default => null,
        };
    }

    public function maxLength(): int
    {
        return match ($this) {
            self::Message => 5000,
            self::Phone => 40,
            default => 190,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $type) => [$type->value, $type->label()], self::cases()), 1, 0);
    }
}
